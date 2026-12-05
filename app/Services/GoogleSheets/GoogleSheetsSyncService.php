<?php

namespace App\Services\GoogleSheets;

use App\Models\Member;
use App\Models\SheetSyncLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class GoogleSheetsSyncService
{
    public static bool $isSyncingFromSheet = false;

    public function __construct(protected GoogleSheetsClient $client)
    {
    }

    public function getClient(): GoogleSheetsClient
    {
        return $this->client;
    }

    public static function withoutSheetSync(callable $callback): mixed
    {
        $previous = static::$isSyncingFromSheet;
        static::$isSyncingFromSheet = true;

        try {
            return $callback();
        } finally {
            static::$isSyncingFromSheet = $previous;
        }
    }

    /**
     * Pull rows from Google Sheets into the local database (Sheet -> System).
     *
     * @return array{processed:int, created:int, updated:int, skipped:int, message:string}
     */
    public function pullFromSheet(bool $respectNewerLocal = false): array
    {
        try {
            $rows = $this->client->fetchSheetRows();
            $stats = $this->importRows($rows, $respectNewerLocal);

            $message = sprintf(
                'Tarik data selesai: %d diproses (%d baru, %d diperbarui, %d dilewati).',
                $stats['processed'],
                $stats['created'],
                $stats['updated'],
                $stats['skipped']
            );

            $this->logSync('sheet_to_system', 'pull', 'success', $stats, $message);

            return array_merge($stats, ['message' => $message]);
        } catch (\Throwable $e) {
            $this->logSync('sheet_to_system', 'pull', 'failed', [], $e->getMessage());
            throw $e;
        }
    }

    /**
     * Push all local members to Google Sheets (System -> Sheet).
     *
     * @return array{processed:int, created:int, updated:int, message:string}
     */
    public function pushAllToSheet(): array
    {
        try {
            $members = Member::orderByRaw('CASE WHEN sheet_row IS NULL THEN 1 ELSE 0 END')
                ->orderBy('sheet_row')
                ->orderBy('id')
                ->get();

            $stats = $this->pushMemberCollection($members);

            $message = sprintf(
                'Kirim ke Sheet selesai: %d member disinkronkan.',
                $stats['processed']
            );

            $this->logSync('system_to_sheet', 'push', 'success', $stats, $message);

            return array_merge($stats, ['message' => $message]);
        } catch (\Throwable $e) {
            $this->logSync('system_to_sheet', 'push', 'failed', [], $e->getMessage());
            throw $e;
        }
    }

    /**
     * Perform a full two-way sync (Sheet <-> System).
     *
     * @return array{pull:array<string,mixed>, push:array<string,mixed>, message:string}
     */
    public function syncTwoWay(): array
    {
        try {
            $rows = $this->client->fetchSheetRows();
            $pullStats = $this->importRows($rows, true);

            $pushStats = ['processed' => 0, 'created' => 0, 'updated' => 0];
            if ($this->client->canWrite()) {
                $toPush = Member::where(function ($q) {
                    $q->whereNull('sheet_synced_at')
                        ->orWhereNull('sheet_row')
                        ->orWhereColumn('updated_at', '>', 'sheet_synced_at');
                })->orderBy('id')->get();

                if ($toPush->isNotEmpty()) {
                    $pushStats = $this->pushMemberCollection($toPush);
                }
            }

            $message = sprintf(
                'Sinkronisasi 2 arah selesai — Dari Sheet: %d baru, %d diperbarui | Ke Sheet: %d dikirim.',
                $pullStats['created'],
                $pullStats['updated'],
                $pushStats['processed']
            );

            $this->logSync('two_way', 'sync', 'success', [
                'processed' => $pullStats['processed'] + $pushStats['processed'],
                'created' => $pullStats['created'],
                'updated' => $pullStats['updated'] + $pushStats['updated'],
            ], $message, [
                'pull' => $pullStats,
                'push' => $pushStats,
                'write_enabled' => $this->client->canWrite(),
            ]);

            return [
                'pull' => $pullStats,
                'push' => $pushStats,
                'message' => $message,
            ];
        } catch (\Throwable $e) {
            $this->logSync('two_way', 'sync', 'failed', [], $e->getMessage());
            throw $e;
        }
    }

    /**
     * Push a single member create/update to Google Sheets.
     */
    public function pushMember(Member $member): void
    {
        if (static::$isSyncingFromSheet || !$this->client->isAutoPushEnabled() || !$this->client->canWrite()) {
            return;
        }

        try {
            $response = $this->client->upsertMemberRow($this->formatMemberForSheet($member));

            static::withoutSheetSync(function () use ($member, $response) {
                $dirty = false;
                if (!empty($response['sheet_row']) && (int) $member->sheet_row !== (int) $response['sheet_row']) {
                    $member->sheet_row = (int) $response['sheet_row'];
                    $dirty = true;
                }
                if (isset($response['sheet_member_no']) && trim((string) $response['sheet_member_no']) !== '' && $member->sheet_member_no !== trim((string) $response['sheet_member_no'])) {
                    $member->sheet_member_no = trim((string) $response['sheet_member_no']);
                    $dirty = true;
                }
                $member->sheet_synced_at = now();
                $dirty = true;

                if ($dirty) {
                    $member->saveQuietly();
                }
            });

            $this->logSync('system_to_sheet', 'upsert', 'success', ['processed' => 1, 'updated' => 1], "Member {$member->full_name} ({$member->member_code}) dikirim ke Google Sheet.");
        } catch (\Throwable $e) {
            Log::warning('Google Sheets auto-push gagal: ' . $e->getMessage(), ['member_id' => $member->id]);
            $this->logSync('system_to_sheet', 'upsert', 'failed', ['processed' => 1], "Gagal kirim {$member->full_name}: " . $e->getMessage());
        }
    }

    /**
     * Delete/clear a member row from Google Sheets when deleted locally.
     */
    public function deleteFromSheet(Member $member): void
    {
        if (static::$isSyncingFromSheet || !$this->client->isAutoPushEnabled() || !$this->client->canWrite()) {
            return;
        }

        $noMember = (string) ($member->sheet_member_no ?: $member->member_code);
        if ($member->sheet_row === null && $noMember === '') {
            return;
        }

        try {
            $this->client->deleteMemberRow($member->sheet_row, $noMember);
            $this->logSync('system_to_sheet', 'delete', 'success', ['processed' => 1, 'deleted' => 1], "Member {$member->full_name} ({$noMember}) dihapus dari Google Sheet.");
        } catch (\Throwable $e) {
            Log::warning('Google Sheets auto-delete gagal: ' . $e->getMessage(), ['member_id' => $member->id]);
            $this->logSync('system_to_sheet', 'delete', 'failed', ['processed' => 1], "Gagal hapus {$member->full_name} di Sheet: " . $e->getMessage());
        }
    }

    /**
     * Handle incoming real-time webhook from Google Apps Script onEdit trigger.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function handleWebhook(array $payload): array
    {
        $action = (string) ($payload['action'] ?? 'upsert');
        $row = is_array($payload['row'] ?? null) ? $payload['row'] : $payload;

        $rowNumber = (int) ($row['row_number'] ?? $row['sheet_row'] ?? 0);
        $fullName = trim((string) ($row['full_name'] ?? $row['nama'] ?? ''));
        $noMember = trim((string) ($row['no_member'] ?? $row['sheet_member_no'] ?? ''));
        $tanggalAktif = trim((string) ($row['tanggal_aktif'] ?? ''));
        $phone = $this->normalizePhone((string) ($row['phone'] ?? $row['no_telephone'] ?? ''));

        if ($action === 'delete' || ($fullName === '' && $rowNumber > $this->client->getHeaderRow())) {
            $deleted = 0;
            static::withoutSheetSync(function () use ($noMember, $rowNumber, &$deleted) {
                $member = $this->findMember($noMember, $rowNumber);
                if ($member) {
                    $member->delete();
                    $deleted = 1;
                }
            });

            $msg = $deleted ? "Webhook: member baris {$rowNumber} dihapus dari sistem." : 'Webhook: baris kosong diabaikan.';
            $this->logSync('webhook', 'delete', 'success', ['processed' => 1, 'deleted' => $deleted], $msg);

            return ['ok' => true, 'deleted' => $deleted, 'message' => $msg];
        }

        $stats = $this->importRows([[
            'row_number' => $rowNumber > 0 ? $rowNumber : null,
            'full_name' => $fullName,
            'no_member' => $noMember,
            'tanggal_aktif' => $tanggalAktif,
            'phone' => $phone,
        ]], false);

        $msg = "Webhook: {$fullName} (" . ($noMember !== '' ? $noMember : "baris {$rowNumber}") . ') disinkronkan.';
        $this->logSync('webhook', 'upsert', 'success', $stats, $msg);

        return array_merge(['ok' => true, 'message' => $msg], $stats);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array{processed:int, created:int, updated:int, skipped:int}
     */
    protected function importRows(array $rows, bool $respectNewerLocal): array
    {
        $processed = 0;
        $created = 0;
        $updated = 0;
        $skipped = 0;

        $defaultPasswordHash = Hash::make('prime123');
        $now = now();

        static::withoutSheetSync(function () use (
            $rows,
            $respectNewerLocal,
            $defaultPasswordHash,
            $now,
            &$processed,
            &$created,
            &$updated,
            &$skipped
        ) {
            DB::transaction(function () use (
                $rows,
                $respectNewerLocal,
                $defaultPasswordHash,
                $now,
                &$processed,
                &$created,
                &$updated,
                &$skipped
            ) {
                $existingMembers = Member::all();
                $bySheetNo = [];
                $byMemberCode = [];
                $bySheetRow = [];

                foreach ($existingMembers as $m) {
                    if ($m->sheet_member_no !== null && $m->sheet_member_no !== '') {
                        $bySheetNo[$m->sheet_member_no] = $m;
                    }
                    $byMemberCode[$m->member_code] = $m;
                    if ($m->sheet_row !== null) {
                        $bySheetRow[$m->sheet_row] = $m;
                    }
                }

                foreach ($rows as $row) {
                    $fullName = trim((string) ($row['full_name'] ?? ''));
                    $noMember = trim((string) ($row['no_member'] ?? ''));
                    $rowNumber = isset($row['row_number']) && $row['row_number'] ? (int) $row['row_number'] : null;

                    if ($fullName === '') {
                        $skipped++;
                        continue;
                    }

                    $processed++;
                    $phone = $this->normalizePhone((string) ($row['phone'] ?? ''));
                    $endDate = $this->parseSheetDate((string) ($row['tanggal_aktif'] ?? ''));
                    $computed = $this->computeStatusAndPayment($endDate);

                    $member = null;
                    if ($noMember !== '' && isset($bySheetNo[$noMember])) {
                        $member = $bySheetNo[$noMember];
                    } elseif ($noMember !== '' && isset($byMemberCode[$noMember])) {
                        $member = $byMemberCode[$noMember];
                    } elseif ($rowNumber !== null && isset($bySheetRow[$rowNumber])) {
                        $member = $bySheetRow[$rowNumber];
                    }

                    if ($member !== null) {
                        if (
                            $respectNewerLocal
                            && $member->sheet_synced_at !== null
                            && $member->updated_at !== null
                            && $member->updated_at->gt($member->sheet_synced_at)
                        ) {
                            $skipped++;
                            continue;
                        }

                        $needsUpdate = false;
                        $newEndDate = $endDate?->toDateString();
                        $oldEndDate = $member->end_date?->toDateString();

                        if ($member->full_name !== $fullName) {
                            $member->full_name = $fullName;
                            $needsUpdate = true;
                        }
                        if ($phone !== '' && $member->phone !== $phone) {
                            $member->phone = $phone;
                            $needsUpdate = true;
                        }
                        if ($oldEndDate !== $newEndDate) {
                            $member->end_date = $newEndDate;
                            $needsUpdate = true;
                        }
                        if ($member->status !== $computed['status']) {
                            $member->status = $computed['status'];
                            $needsUpdate = true;
                        }
                        if ($member->payment_status !== $computed['payment_status']) {
                            $member->payment_status = $computed['payment_status'];
                            $needsUpdate = true;
                        }
                        if ($noMember !== '' && $member->sheet_member_no !== $noMember) {
                            $member->sheet_member_no = $noMember;
                            $needsUpdate = true;
                        }
                        if ($rowNumber !== null && $member->sheet_row !== $rowNumber) {
                            $member->sheet_row = $rowNumber;
                            $needsUpdate = true;
                        }

                        if ($needsUpdate) {
                            $member->sheet_synced_at = $now;
                            $member->saveQuietly();
                            $updated++;
                        } else {
                            if ($member->sheet_synced_at === null) {
                                $member->sheet_synced_at = $now;
                                $member->saveQuietly();
                            }
                            $skipped++;
                        }

                        if ($member->sheet_member_no !== null && $member->sheet_member_no !== '') {
                            $bySheetNo[$member->sheet_member_no] = $member;
                        }
                        if ($member->sheet_row !== null) {
                            $bySheetRow[$member->sheet_row] = $member;
                        }
                    } else {
                        $memberCode = $this->resolveUniqueMemberCode($noMember, $rowNumber, $byMemberCode);

                        $member = Member::create([
                            'member_code'     => $memberCode,
                            'sheet_member_no' => $noMember !== '' ? $noMember : $memberCode,
                            'sheet_row'       => $rowNumber,
                            'sheet_synced_at' => $now,
                            'full_name'       => $fullName,
                            'phone'           => $phone,
                            'password'        => $defaultPasswordHash,
                            'category'        => 'general',
                            'status'          => $computed['status'],
                            'payment_status'  => $computed['payment_status'],
                            'end_date'        => $endDate?->toDateString(),
                        ]);

                        $byMemberCode[$member->member_code] = $member;
                        if ($member->sheet_member_no !== null && $member->sheet_member_no !== '') {
                            $bySheetNo[$member->sheet_member_no] = $member;
                        }
                        if ($member->sheet_row !== null) {
                            $bySheetRow[$member->sheet_row] = $member;
                        }
                        $created++;
                    }
                }
            });
        });

        return compact('processed', 'created', 'updated', 'skipped');
    }

    /**
     * @param \Illuminate\Support\Collection<int, Member> $members
     * @return array{processed:int, created:int, updated:int}
     */
    protected function pushMemberCollection($members): array
    {
        $processed = 0;
        $updated = 0;
        $memberMap = $members->keyBy('id');

        foreach ($members->chunk(300) as $chunk) {
            $payload = [];
            foreach ($chunk as $member) {
                $payload[] = $this->formatMemberForSheet($member);
                $processed++;
            }

            $response = $this->client->upsertBatch($payload);

            static::withoutSheetSync(function () use ($response, $memberMap, $chunk, &$updated) {
                $now = now();
                $results = $response['results'] ?? [];

                foreach ($results as $res) {
                    $memberId = $res['member_id'] ?? null;
                    $member = $memberId ? $memberMap->get($memberId) : null;
                    if (!$member) {
                        continue;
                    }
                    if (!empty($res['sheet_row'])) {
                        $member->sheet_row = (int) $res['sheet_row'];
                    }
                    if (isset($res['sheet_member_no']) && trim((string) $res['sheet_member_no']) !== '') {
                        $member->sheet_member_no = trim((string) $res['sheet_member_no']);
                    }
                    $member->sheet_synced_at = $now;
                    $member->saveQuietly();
                    $updated++;
                }

                if (empty($results)) {
                    foreach ($chunk as $member) {
                        $member->sheet_synced_at = $now;
                        $member->saveQuietly();
                        $updated++;
                    }
                }
            });
        }

        return [
            'processed' => $processed,
            'created' => 0,
            'updated' => $updated,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatMemberForSheet(Member $member): array
    {
        return [
            'member_id'       => $member->id,
            'sheet_row'       => $member->sheet_row,
            'sheet_member_no' => $member->sheet_member_no !== null && $member->sheet_member_no !== ''
                ? $member->sheet_member_no
                : null,
            'member_code'     => $member->member_code,
            'auto_assign_no'  => $member->sheet_member_no === null || $member->sheet_member_no === '',
            'full_name'       => $member->full_name,
            'tanggal_aktif'   => $member->end_date ? $member->end_date->format('n/j/Y') : '',
            'phone'           => $member->phone ?: '',
        ];
    }

    public function parseSheetDate(?string $raw): ?Carbon
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        foreach (['n/j/Y', 'm/d/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $raw);
                if ($dt !== false) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return Carbon::parse($raw)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{status:string, payment_status:string}
     */
    public function computeStatusAndPayment(?Carbon $endDate): array
    {
        if ($endDate === null) {
            return ['status' => 'pending', 'payment_status' => 'unpaid'];
        }

        $days = today()->diffInDays($endDate, false);
        if ($days < 0) {
            return ['status' => 'expired', 'payment_status' => 'unpaid'];
        }
        if ($days <= 7) {
            return ['status' => 'expiring', 'payment_status' => 'paid'];
        }

        return ['status' => 'active', 'payment_status' => 'paid'];
    }

    public function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/\s+/', '', trim($phone));
        return $cleaned ?? '';
    }

    protected function findMember(string $noMember, int $rowNumber): ?Member
    {
        if ($noMember !== '') {
            $m = Member::where('sheet_member_no', $noMember)->first()
                ?? Member::where('member_code', $noMember)->first();
            if ($m) {
                return $m;
            }
        }

        if ($rowNumber > 0) {
            return Member::where('sheet_row', $rowNumber)->first();
        }

        return null;
    }

    /**
     * @param array<string, Member> $byMemberCode
     */
    protected function resolveUniqueMemberCode(string $noMember, ?int $rowNumber, array $byMemberCode): string
    {
        $candidate = $noMember !== '' ? $noMember : ($rowNumber ? 'SHEET-' . $rowNumber : Member::generateMemberCode());

        if (!isset($byMemberCode[$candidate])) {
            return $candidate;
        }

        $suffix = 1;
        while (isset($byMemberCode["{$candidate}-{$suffix}"])) {
            $suffix++;
        }

        return "{$candidate}-{$suffix}";
    }

    /**
     * @param array<string, int> $stats
     * @param array<string, mixed>|null $details
     */
    protected function logSync(string $direction, string $action, string $status, array $stats, string $message, ?array $details = null): void
    {
        try {
            SheetSyncLog::create([
                'direction'       => $direction,
                'action'          => $action,
                'status'          => $status,
                'processed_count' => $stats['processed'] ?? 0,
                'created_count'   => $stats['created'] ?? 0,
                'updated_count'   => $stats['updated'] ?? 0,
                'deleted_count'   => $stats['deleted'] ?? 0,
                'message'         => $message,
                'details'         => $details,
            ]);
        } catch (\Throwable) {
            // Do not break sync flow if logging fails
        }
    }
}
