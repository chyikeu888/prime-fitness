<?php

namespace App\Services;

use App\Models\Member;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;
use GuzzleHttp\Client as GuzzleClient;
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

        $credentialsPath = config('services.google.sheets.credentials');
        if (empty($credentialsPath) || !is_file($credentialsPath)) {
            throw new \RuntimeException('File kredensial Google Service Account tidak ditemukan di: ' . ($credentialsPath ?: '(kosong)'));
        }

        $client->setAuthConfig($credentialsPath);
        $client->setHttpClient($this->makeHttpClient());

        return new Sheets($client);
    }

    protected function makeHttpClient(): GuzzleClient
    {
        $options = [
            'connect_timeout'  => 5,
            'timeout'          => 15,
            'force_ip_resolve' => 'v4',
        ];

        $caBundle = $this->resolveCaBundle();
        if ($caBundle !== null) {
            $options['verify'] = $caBundle;
        }

        return new GuzzleClient($options);
    }

    protected function resolveCaBundle(): ?string
    {
        $candidates = array_filter([
            ini_get('curl.cainfo') ?: null,
            ini_get('openssl.cafile') ?: null,
            'C:\\laragon\\etc\\ssl\\cacert.pem',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
            storage_path('app/google/cacert.pem'),
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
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
     * Sinkronisasi satu arah: Google Sheets -> Database MySQL (tanpa duplikasi).
     *
     * @return array{created: int, updated: int, skipped: int, total_sheets: int}
     */
    public function syncFromSheets(string $sheetName = self::SHEET_NAME): array
    {
        $data = $this->getMembers($sheetName);
        $sheetRows = $data['members'];

        $existingByCode = Member::all()->keyBy('member_code');

        return DB::transaction(function () use ($sheetRows, $existingByCode) {
            $created = 0;
            $updated = 0;
            $skipped = 0;
            $defaultPasswordHash = null;

            foreach ($sheetRows as $row) {
                $memberCode = $row['no_member'];
                if ($memberCode === '') {
                    $skipped++;
                    continue;
                }

                $endDate = $this->parseSheetDate($row['tanggal_aktif']);
                $status = $this->resolveStatus($row['keterangan'], $endDate);
                $phone = $row['no_telephone'] !== '' ? $row['no_telephone'] : '-';

                /** @var Member|null $existing */
                $existing = $existingByCode->get($memberCode);

                if (!$existing) {
                    $defaultPasswordHash ??= Hash::make(Str::random(16));
                    $member = Member::create([
                        'member_code'    => $memberCode,
                        'full_name'      => $row['nama'],
                        'phone'          => $phone,
                        'password'       => $defaultPasswordHash,
                        'category'       => 'general',
                        'start_date'     => $endDate ? $endDate->copy()->subMonth()->toDateString() : null,
                        'end_date'       => $endDate?->toDateString(),
                        'status'         => $status,
                        'payment_status' => $status === 'pending' || $status === 'expired' ? 'unpaid' : 'paid',
                    ]);
                    $existingByCode->put($memberCode, $member);
                    $created++;
                    continue;
                }

                $dirty = false;

                if ($existing->full_name !== $row['nama']) {
                    $existing->full_name = $row['nama'];
                    $dirty = true;
                }

                if ($row['no_telephone'] !== '' && $existing->phone !== $row['no_telephone']) {
                    $existing->phone = $row['no_telephone'];
                    $dirty = true;
                }

                $newEndDateStr = $endDate?->toDateString();
                $oldEndDateStr = $existing->end_date?->toDateString();
                if ($newEndDateStr !== null && $newEndDateStr !== $oldEndDateStr) {
                    $existing->end_date = $newEndDateStr;
                    $existing->payment_status = in_array($status, ['active', 'expiring'], true) ? 'paid' : 'unpaid';
                    $dirty = true;
                }

                if ($existing->status !== $status) {
                    $existing->status = $status;
                    $dirty = true;
                }

                if ($dirty) {
                    $existing->saveQuietly();
                    $updated++;
                } else {
                    $skipped++;
                }
            }

            return [
                'created'      => $created,
                'updated'      => $updated,
                'skipped'      => $skipped,
                'total_sheets' => count($sheetRows),
            ];
        });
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

        // Jika belum ada di spreadsheet, tulis di baris baru setelah semua baris existing
        if ($targetRow === null) {
            $targetRow = max($lastDataRow + 1, count($values) + 3);
        }

        $phoneValue = $member->phone ?? '';
        if ($phoneValue !== '' && (str_starts_with($phoneValue, '0') || str_starts_with($phoneValue, '+'))) {
            $phoneValue = "'" . $phoneValue;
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
            $member->full_name,
            $member->member_code,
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
            if ($days <= 0) {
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
