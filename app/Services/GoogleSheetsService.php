<?php

namespace App\Services;

use App\Models\Member;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GoogleSheetsService
{
    public const SHEET_NAME = 'DAFTAR';

    protected function makeService(): Sheets
    {
        $client = new Client();
        $client->setApplicationName('Prime Fitness');
        $client->setScopes([
            Sheets::SPREADSHEETS,
        ]);
        $client->setAuthConfig(
            config('services.google.sheets.credentials')
        );

        return new Sheets($client);
    }

    public function getSpreadsheetTitle(): string
    {
        $service = $this->makeService();
        $spreadsheetId = config('services.google.sheets.spreadsheet_id');
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);

        return (string) $spreadsheet->getProperties()->getTitle();
    }

    /**
     * Membaca daftar member dari sheet DAFTAR (header di baris 3, data mulai baris 4).
     *
     * @return array{spreadsheet: string, sheet: string, members: array<int, array<string, mixed>>}
     */
    public function getMembers(string $sheetName = self::SHEET_NAME): array
    {
        $service = $this->makeService();
        $spreadsheetId = config('services.google.sheets.spreadsheet_id');
        $spreadsheet = $service->spreadsheets->get($spreadsheetId);
        $title = (string) $spreadsheet->getProperties()->getTitle();

        $escapedSheet = str_replace("'", "''", $sheetName);
        $range = "'{$escapedSheet}'!A3:F";
        $values = $service->spreadsheets_values->get($spreadsheetId, $range)->getValues() ?? [];

        if (empty($values)) {
            throw new \RuntimeException("Sheet '{$sheetName}' kosong atau header tidak ditemukan pada baris 3.");
        }

        // Baris index 0 adalah header di baris 3 sheet
        $members = [];

        foreach ($values as $idx => $row) {
            if ($idx === 0) {
                continue;
            }

            $nama = trim((string) ($row[0] ?? ''));
            $noMember = trim((string) ($row[1] ?? ''));
            $tanggalAktif = trim((string) ($row[2] ?? ''));
            $keterangan = trim((string) ($row[3] ?? ''));
            $masaAktif = trim((string) ($row[4] ?? ''));
            $noTelephone = trim((string) ($row[5] ?? ''));

            // Lewati baris kosong atau baris placeholder yang hanya berisi nomor urut tanpa nama
            if ($nama === '') {
                continue;
            }

            $members[] = [
                'sheet_row'     => $idx + 3,
                'nama'          => $nama,
                'no_member'     => $noMember,
                'tanggal_aktif' => $tanggalAktif,
                'keterangan'    => $keterangan,
                'masa_aktif'    => $masaAktif,
                'no_telephone'  => $noTelephone,
            ];
        }

        return [
            'spreadsheet' => $title,
            'sheet'       => $sheetName,
            'members'     => $members,
        ];
    }

    /**
     * Sinkronisasi Master Data: Google Sheets -> Database MySQL.
     * - Data baru & perubahan di Spreadsheet diterapkan ke MySQL (Spreadsheet menang saat konflik).
     * - Member yang tidak lagi ada di Spreadsheet diarsipkan (archived_at) tanpa hapus permanen.
     * - Password, QR token, riwayat pembayaran, dan check-in tetap aman.
     *
     * @return array{created: int, updated: int, archived: int, skipped: int, total_sheets: int}
     */
    public function syncFromSheets(string $sheetName = self::SHEET_NAME): array
    {
        $data = $this->getMembers($sheetName);
        $sheetRows = $data['members'];
        $placeholderPasswordHash = Hash::make(Str::random(32));

        $lock = Cache::lock('google_sheets_sync_members_lock', 60);
        if (!$lock->get()) {
            return [
                'created'      => 0,
                'updated'      => 0,
                'archived'     => 0,
                'skipped'      => count($sheetRows),
                'total_sheets' => count($sheetRows),
            ];
        }

        try {
            return DB::transaction(function () use ($sheetRows, $placeholderPasswordHash) {
                $existingByCode = Member::withoutGlobalScope('not_archived')
                    ->get()
                    ->keyBy('member_code');

                $created = 0;
                $updated = 0;
                $archived = 0;
                $skipped = 0;
                $seenCodes = [];

                foreach ($sheetRows as $row) {
                    $memberCode = $row['no_member'];
                    if ($memberCode === '') {
                        $skipped++;
                        continue;
                    }

                    $seenCodes[$memberCode] = true;

                    $endDate = $this->parseSheetDate($row['tanggal_aktif']);
                    $status = $this->resolveStatus($row['keterangan'], $endDate);
                    $phone = $row['no_telephone'] !== '' ? $row['no_telephone'] : '-';
                    $paymentStatus = in_array($status, ['pending', 'expired'], true) ? 'unpaid' : 'paid';

                    /** @var Member|null $existing */
                    $existing = $existingByCode->get($memberCode);

                    if (!$existing) {
                        $member = Member::create([
                            'member_code'    => $memberCode,
                            'full_name'      => $row['nama'],
                            'phone'          => $phone,
                            'password'       => $placeholderPasswordHash,
                            'category'       => 'general',
                            'start_date'     => $endDate ? $endDate->copy()->subMonth()->toDateString() : null,
                            'end_date'       => $endDate?->toDateString(),
                            'status'         => $status,
                            'payment_status' => $paymentStatus,
                            'archived_at'    => null,
                        ]);
                        $existingByCode->put($memberCode, $member);
                        $created++;
                        continue;
                    }

                    $dirty = false;

                    if ($existing->archived_at !== null) {
                        $existing->archived_at = null;
                        $dirty = true;
                    }

                    if ($existing->full_name !== $row['nama']) {
                        $existing->full_name = $row['nama'];
                        $dirty = true;
                    }

                    if ($existing->phone !== $phone) {
                        $existing->phone = $phone;
                        $dirty = true;
                    }

                    $newEndDateStr = $endDate?->toDateString();
                    $oldEndDateStr = $existing->end_date?->toDateString();
                    if ($newEndDateStr !== $oldEndDateStr) {
                        $existing->end_date = $newEndDateStr;
                        if ($newEndDateStr !== null && !$existing->start_date) {
                            $existing->start_date = $endDate->copy()->subMonth()->toDateString();
                        }
                        $dirty = true;
                    }

                    if ($existing->status !== $status) {
                        $existing->status = $status;
                        $dirty = true;
                    }

                    if ($existing->payment_status !== $paymentStatus) {
                        $existing->payment_status = $paymentStatus;
                        $dirty = true;
                    }

                    if ($dirty) {
                        $existing->saveQuietly();
                        $updated++;
                    } else {
                        $skipped++;
                    }
                }

                foreach ($existingByCode as $code => $member) {
                    if (!isset($seenCodes[$code]) && $member->archived_at === null) {
                        $member->archived_at = now();
                        $member->saveQuietly();
                        $archived++;
                    }
                }

                return [
                    'created'      => $created,
                    'updated'      => $updated,
                    'archived'     => $archived,
                    'skipped'      => $skipped,
                    'total_sheets' => count($sheetRows),
                ];
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * Sinkronisasi satu member: Website (MySQL) -> Google Sheets (insert atau update tanpa duplikasi).
     */
    public function upsertMember(Member $member, string $sheetName = self::SHEET_NAME): void
    {
        $service = $this->makeService();
        $spreadsheetId = config('services.google.sheets.spreadsheet_id');
        $escapedSheet = str_replace("'", "''", $sheetName);

        // Cari baris berdasarkan NO MEMBER (Kolom B) atau NAMA + NO TELEPHONE
        $values = $service->spreadsheets_values->get($spreadsheetId, "'{$escapedSheet}'!A3:F")->getValues() ?? [];

        $targetRow = null;
        $lastDataRow = 3;

        foreach ($values as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $sheetRowNum = $idx + 3;
            $rowName = trim((string) ($row[0] ?? ''));
            $rowCode = trim((string) ($row[1] ?? ''));

            if ($rowName !== '') {
                $lastDataRow = $sheetRowNum;
            }

            if ($rowCode !== '' && $rowCode === $member->member_code) {
                $targetRow = $sheetRowNum;
                break;
            }
        }

        // Jika belum ada di spreadsheet, tulis tepat setelah baris data terakhir
        if ($targetRow === null) {
            $targetRow = $lastDataRow + 1;
        }

        $phoneValue = trim((string) ($member->phone ?? ''));
        if ($phoneValue !== '' && (str_starts_with($phoneValue, '0') || str_starts_with($phoneValue, '+'))) {
            $phoneValue = "'" . $phoneValue;
        }

        $codeValue = trim((string) $member->member_code);
        if (preg_match('/^0\d+$/', $codeValue)) {
            $codeValue = "'" . $codeValue;
        }

        if ($member->end_date) {
            $dateValue = $member->end_date->format('d/m/Y');
            $ketValue = "=IF(C{$targetRow}>=TODAY(),\"Aktif\",\"Expired\")";
            $daysValue = "=DAYS(C{$targetRow},TODAY())";
        } else {
            $dateValue = '';
            $ketValue = $member->status === 'pending' ? 'Pending' : ($member->status_label ?? 'Pending');
            $daysValue = '0';
        }

        $rowPayload = [[
            trim((string) $member->full_name),
            $codeValue,
            $dateValue,
            $ketValue,
            $daysValue,
            $phoneValue,
        ]];

        $body = new ValueRange(['values' => $rowPayload]);
        $writeRange = "'{$escapedSheet}'!A{$targetRow}:F{$targetRow}";

        $service->spreadsheets_values->update(
            $spreadsheetId,
            $writeRange,
            $body,
            ['valueInputOption' => 'USER_ENTERED']
        );
    }

    /**
     * Merapikan baris kosong, nomor member lompat, duplikasi nomor member, spasi berlebih,
     * format tanggal/telepon, dan formula baris di sheet DAFTAR secara berurutan mulai 001.
     *
     * @return array{total_rows: int, cleared_rows: int, duplicates_fixed: int, gaps_fixed: int, blank_rows_removed: int, renumbered: array<int, array{old_code: string, new_code: string, name: string}>}
     */
    public function repairMemberSequence(string $sheetName = self::SHEET_NAME): array
    {
        $service = $this->makeService();
        $spreadsheetId = config('services.google.sheets.spreadsheet_id');
        $escapedSheet = str_replace("'", "''", $sheetName);

        $values = $service->spreadsheets_values->get($spreadsheetId, "'{$escapedSheet}'!A3:F")->getValues() ?? [];
        if (empty($values)) {
            throw new \RuntimeException("Sheet '{$sheetName}' kosong atau header tidak ditemukan pada baris 3.");
        }

        $cleanEntries = [];
        $blankRowsRemoved = 0;
        $seenOldCodes = [];
        $duplicatesFixed = 0;

        foreach ($values as $idx => $row) {
            if ($idx === 0) {
                continue;
            }

            $nama = trim((string) ($row[0] ?? ''));
            $oldCode = trim((string) ($row[1] ?? ''));
            $tanggalRaw = trim((string) ($row[2] ?? ''));
            $keteranganRaw = trim((string) ($row[3] ?? ''));
            $telp = trim((string) ($row[5] ?? ''));

            if ($nama === '') {
                $blankRowsRemoved++;
                continue;
            }

            if ($oldCode !== '') {
                if (isset($seenOldCodes[$oldCode])) {
                    $duplicatesFixed++;
                }
                $seenOldCodes[$oldCode] = true;
            }

            $parsedDate = $this->parseSheetDate($tanggalRaw);

            $cleanEntries[] = [
                'nama'       => $nama,
                'old_code'   => $oldCode,
                'end_date'   => $parsedDate,
                'date_raw'   => $tanggalRaw,
                'keterangan' => $keteranganRaw,
                'telp'       => $telp === '-' ? '' : $telp,
            ];
        }

        $rowsToWrite = [];
        $renumbered = [];
        $gapsFixed = 0;

        foreach ($cleanEntries as $index => $entry) {
            $seqNum = $index + 1;
            $newCodePlain = $seqNum < 1000
                ? str_pad((string) $seqNum, 3, '0', STR_PAD_LEFT)
                : (string) $seqNum;

            if ($entry['old_code'] !== $newCodePlain) {
                $gapsFixed++;
                $renumbered[] = [
                    'old_code' => $entry['old_code'],
                    'new_code' => $newCodePlain,
                    'name'     => $entry['nama'],
                ];
            }

            $sheetRow = $index + 4;
            $codeCell = preg_match('/^0\d+$/', $newCodePlain) ? "'" . $newCodePlain : $newCodePlain;

            if ($entry['end_date'] !== null) {
                $dateCell = $entry['end_date']->format('d/m/Y');
                $ketCell = "=IF(C{$sheetRow}>=TODAY(),\"Aktif\",\"Expired\")";
                $daysCell = "=DAYS(C{$sheetRow},TODAY())";
            } else {
                $dateCell = $entry['date_raw'];
                $ketCell = $entry['keterangan'] !== '' ? $entry['keterangan'] : 'Pending';
                $daysCell = '0';
            }

            $phoneCell = $entry['telp'];
            if ($phoneCell !== '' && (str_starts_with($phoneCell, '0') || str_starts_with($phoneCell, '+'))) {
                $phoneCell = "'" . $phoneCell;
            }

            $rowsToWrite[] = [
                $entry['nama'],
                $codeCell,
                $dateCell,
                $ketCell,
                $daysCell,
                $phoneCell,
            ];
        }

        $totalRows = count($rowsToWrite);
        $lastWrittenRow = 3 + $totalRows;
        $existingLastRow = 2 + count($values);

        if ($totalRows > 0) {
            foreach (array_chunk($rowsToWrite, 500) as $chunkIdx => $chunk) {
                $startRow = 4 + ($chunkIdx * 500);
                $endRow = $startRow + count($chunk) - 1;
                $service->spreadsheets_values->update(
                    $spreadsheetId,
                    "'{$escapedSheet}'!A{$startRow}:F{$endRow}",
                    new ValueRange(['values' => $chunk]),
                    ['valueInputOption' => 'USER_ENTERED']
                );
            }
        }

        $clearedRows = 0;
        if ($existingLastRow > $lastWrittenRow) {
            $clearStart = $lastWrittenRow + 1;
            $service->spreadsheets_values->clear(
                $spreadsheetId,
                "'{$escapedSheet}'!A{$clearStart}:F{$existingLastRow}",
                new \Google\Service\Sheets\ClearValuesRequest()
            );
            $clearedRows = $existingLastRow - $lastWrittenRow;
        }

        return [
            'total_rows'         => $totalRows,
            'cleared_rows'       => $clearedRows,
            'duplicates_fixed'   => $duplicatesFixed,
            'gaps_fixed'         => $gapsFixed,
            'blank_rows_removed' => $blankRowsRemoved,
            'renumbered'         => $renumbered,
        ];
    }

    protected function parseSheetDate(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        foreach (['d/m/Y', 'j/n/Y', 'Y-m-d', 'd-m-Y', 'm/d/Y'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $value);
                if ($dt !== false) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable) {
                // Coba format berikutnya
            }
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function resolveStatus(string $keterangan, ?Carbon $endDate): string
    {
        $ket = mb_strtolower(trim($keterangan));

        if (str_contains($ket, 'pending')) {
            return 'pending';
        }

        if ($endDate !== null) {
            $days = now()->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false);
            if ($days < 0) {
                return 'expired';
            }
            if ($days <= 7) {
                return 'expiring';
            }

            return 'active';
        }

        if (str_contains($ket, 'expired')) {
            return 'expired';
        }
        if (str_contains($ket, 'aktif')) {
            return 'active';
        }

        return 'pending';
    }
}
