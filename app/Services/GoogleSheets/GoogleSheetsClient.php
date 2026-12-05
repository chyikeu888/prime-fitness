<?php

namespace App\Services\GoogleSheets;

use App\Models\SheetSyncSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSheetsClient
{
    public function getSpreadsheetId(): string
    {
        return (string) SheetSyncSetting::getConfig('spreadsheet_id', '14_VbALl-1d8Bel3KdElZP_-ZMGM6WEC9F8bmWqtoPSk');
    }

    public function getGid(): string
    {
        return (string) SheetSyncSetting::getConfig('gid', '1719927540');
    }

    public function getSheetName(): string
    {
        return (string) SheetSyncSetting::getConfig('sheet_name', 'DAFTAR');
    }

    public function getHeaderRow(): int
    {
        return max(1, (int) SheetSyncSetting::getConfig('header_row', 3));
    }

    public function getDriver(): string
    {
        return (string) SheetSyncSetting::getConfig('driver', 'apps_script');
    }

    public function getWebhookUrl(): string
    {
        return trim((string) SheetSyncSetting::getConfig('webhook_url', ''));
    }

    public function getWebhookSecret(): string
    {
        return trim((string) SheetSyncSetting::getConfig('webhook_secret', ''));
    }

    public function getCredentialsPath(): string
    {
        $path = trim((string) SheetSyncSetting::getConfig('credentials_path', storage_path('app/google-service-account.json')));
        if ($path === '') {
            return storage_path('app/google-service-account.json');
        }

        if (preg_match('/^[A-Za-z]:[\\\\\/]|^\//', $path)) {
            return $path;
        }

        return base_path($path);
    }

    public function isAutoPushEnabled(): bool
    {
        $val = SheetSyncSetting::getConfig('auto_push', true);
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function isAutoPullEnabled(): bool
    {
        $val = SheetSyncSetting::getConfig('auto_pull', false);
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function getSpreadsheetUrl(): string
    {
        return sprintf(
            'https://docs.google.com/spreadsheets/d/%s/edit?gid=%s#gid=%s',
            $this->getSpreadsheetId(),
            $this->getGid(),
            $this->getGid()
        );
    }

    public function getCsvExportUrl(): string
    {
        return sprintf(
            'https://docs.google.com/spreadsheets/d/%s/export?format=csv&gid=%s',
            $this->getSpreadsheetId(),
            $this->getGid()
        );
    }

    public function canWrite(): bool
    {
        return match ($this->getDriver()) {
            'service_account' => is_file($this->getCredentialsPath()),
            'apps_script' => $this->getWebhookUrl() !== '',
            default => false,
        };
    }

    /**
     * Fetch all data rows after header_row with 1-based sheet row numbers.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchSheetRows(): array
    {
        $driver = $this->getDriver();

        if ($driver === 'service_account' && is_file($this->getCredentialsPath())) {
            return $this->readViaServiceAccount();
        }

        try {
            return $this->readViaCsvExport();
        } catch (\Throwable $e) {
            if ($this->getWebhookUrl() !== '') {
                return $this->readViaAppsScript();
            }
            throw $e;
        }
    }

    protected function http(int $timeout = 25): PendingRequest
    {
        $options = [
            'force_ip_resolve' => 'v4',
        ];

        $caBundle = $this->resolveCaBundlePath();
        if ($caBundle !== null) {
            $options['verify'] = $caBundle;
        }

        return Http::timeout($timeout)->withOptions($options);
    }

    protected function resolveCaBundlePath(): ?string
    {
        $custom = trim((string) config('services.google_sheets.ca_bundle', ''));
        if ($custom !== '' && is_file($custom)) {
            return $custom;
        }

        $iniCa = trim((string) ini_get('curl.cainfo')) ?: trim((string) ini_get('openssl.cafile'));
        if ($iniCa !== '' && is_file($iniCa)) {
            return $iniCa;
        }

        foreach ([
            'C:\\laragon\\etc\\ssl\\cacert.pem',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readViaCsvExport(): array
    {
        $response = $this->http(25)->get($this->getCsvExportUrl());

        if (!$response->successful()) {
            throw new RuntimeException('Gagal mengunduh CSV Google Sheets (HTTP ' . $response->status() . '). Pastikan spreadsheet dapat diakses atau gunakan Apps Script / Service Account.');
        }

        $body = $response->body();
        if (str_starts_with(ltrim($body), '<!DOCTYPE html') || str_starts_with(ltrim($body), '<html')) {
            throw new RuntimeException('Spreadsheet mengembalikan halaman login HTML (akses privat). Ubah akses ke "Anyone with the link" atau gunakan Apps Script / Service Account.');
        }

        // Strip UTF-8 BOM if present
        $body = preg_replace('/^\xEF\xBB\xBF/', '', $body) ?? $body;

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $body);
        rewind($stream);

        $rows = [];
        $rowIndex = 0;
        $headerRow = $this->getHeaderRow();

        while (($cols = fgetcsv($stream)) !== false) {
            $rowIndex++;
            if ($rowIndex <= $headerRow) {
                continue;
            }
            $rows[] = $this->mapColumnsToRow($rowIndex, $cols);
        }

        fclose($stream);
        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readViaAppsScript(): array
    {
        $url = $this->getWebhookUrl();
        if ($url === '') {
            throw new RuntimeException('URL Google Apps Script belum diatur.');
        }

        $response = $this->http(25)->get($url, [
            'action' => 'read',
            'secret' => $this->getWebhookSecret(),
            'sheet_name' => $this->getSheetName(),
            'header_row' => $this->getHeaderRow(),
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Apps Script gagal merespons (HTTP ' . $response->status() . ').');
        }

        $json = $response->json();
        if (!is_array($json) || empty($json['ok'])) {
            throw new RuntimeException($json['error'] ?? 'Respons Apps Script tidak valid.');
        }

        $rows = [];
        foreach ($json['rows'] ?? [] as $item) {
            $rowNumber = (int) ($item['row_number'] ?? 0);
            if ($rowNumber <= $this->getHeaderRow()) {
                continue;
            }
            $rows[] = [
                'row_number'    => $rowNumber,
                'full_name'     => trim((string) ($item['full_name'] ?? '')),
                'no_member'     => trim((string) ($item['no_member'] ?? '')),
                'tanggal_aktif' => trim((string) ($item['tanggal_aktif'] ?? '')),
                'keterangan'    => trim((string) ($item['keterangan'] ?? '')),
                'masa_aktif'    => trim((string) ($item['masa_aktif'] ?? '')),
                'phone'         => trim((string) ($item['phone'] ?? '')),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readViaServiceAccount(): array
    {
        $token = $this->getServiceAccountAccessToken();
        $spreadsheetId = $this->getSpreadsheetId();
        $sheetName = $this->getSheetName();
        $startRow = $this->getHeaderRow() + 1;
        $range = rawurlencode("{$sheetName}!A{$startRow}:F");

        $response = $this->http(25)
            ->withToken($token)
            ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}");

        if (!$response->successful()) {
            throw new RuntimeException('Google Sheets API gagal membaca data: ' . $response->body());
        }

        $values = $response->json('values') ?? [];
        $rows = [];

        foreach ($values as $offset => $cols) {
            $rows[] = $this->mapColumnsToRow($startRow + $offset, $cols);
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $rowPayload
     * @return array<string, mixed>
     */
    public function upsertMemberRow(array $rowPayload): array
    {
        $driver = $this->getDriver();

        if ($driver === 'apps_script') {
            return $this->callAppsScript([
                'action' => 'upsert',
                'sheet_name' => $this->getSheetName(),
                'header_row' => $this->getHeaderRow(),
                'row' => $rowPayload,
            ]);
        }

        if ($driver === 'service_account') {
            return $this->upsertViaServiceAccount($rowPayload);
        }

        throw new RuntimeException('Driver tulis Google Sheets belum aktif (gunakan apps_script atau service_account).');
    }

    /**
     * @param array<int, array<string, mixed>> $rowsPayload
     * @return array<string, mixed>
     */
    public function upsertBatch(array $rowsPayload): array
    {
        $driver = $this->getDriver();

        if ($driver === 'apps_script') {
            return $this->callAppsScript([
                'action' => 'upsert_batch',
                'sheet_name' => $this->getSheetName(),
                'header_row' => $this->getHeaderRow(),
                'rows' => $rowsPayload,
            ], 60);
        }

        if ($driver === 'service_account') {
            $results = [];
            foreach ($rowsPayload as $row) {
                $results[] = $this->upsertViaServiceAccount($row);
            }
            return [
                'ok' => true,
                'results' => $results,
            ];
        }

        throw new RuntimeException('Driver tulis Google Sheets belum aktif (gunakan apps_script atau service_account).');
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteMemberRow(?int $sheetRow, string $sheetMemberNo): array
    {
        $driver = $this->getDriver();

        if ($driver === 'apps_script') {
            return $this->callAppsScript([
                'action' => 'delete',
                'sheet_name' => $this->getSheetName(),
                'header_row' => $this->getHeaderRow(),
                'sheet_row' => $sheetRow,
                'sheet_member_no' => $sheetMemberNo,
            ]);
        }

        if ($driver === 'service_account') {
            return $this->clearViaServiceAccount($sheetRow, $sheetMemberNo);
        }

        throw new RuntimeException('Driver tulis Google Sheets belum aktif.');
    }

    /**
     * @return array<string, mixed>
     */
    public function testWriteConnection(): array
    {
        $driver = $this->getDriver();

        if ($driver === 'apps_script') {
            if ($this->getWebhookUrl() === '') {
                return ['ok' => false, 'message' => 'URL Google Apps Script belum diisi.'];
            }
            return $this->callAppsScript([
                'action' => 'ping',
                'sheet_name' => $this->getSheetName(),
            ]);
        }

        if ($driver === 'service_account') {
            if (!is_file($this->getCredentialsPath())) {
                return ['ok' => false, 'message' => 'File JSON Service Account tidak ditemukan di: ' . $this->getCredentialsPath()];
            }
            $rows = $this->readViaServiceAccount();
            return ['ok' => true, 'message' => 'Terhubung ke Google Sheets API v4 (' . count($rows) . ' baris terbaca).'];
        }

        return ['ok' => false, 'message' => 'Mode hanya-baca (CSV) aktif.'];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function callAppsScript(array $payload, int $timeout = 12): array
    {
        $url = $this->getWebhookUrl();
        if ($url === '') {
            throw new RuntimeException('URL Google Apps Script belum dikonfigurasi.');
        }

        $payload['secret'] = $this->getWebhookSecret();

        $response = $this->http($timeout)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post($url, $payload);

        if (!$response->successful()) {
            throw new RuntimeException('Apps Script HTTP error ' . $response->status() . ': ' . $response->body());
        }

        $json = $response->json();
        if (!is_array($json) || empty($json['ok'])) {
            throw new RuntimeException($json['error'] ?? 'Apps Script mengembalikan error yang tidak diketahui.');
        }

        return $json;
    }

    /**
     * @param array<string, mixed> $rowPayload
     * @return array<string, mixed>
     */
    protected function upsertViaServiceAccount(array $rowPayload): array
    {
        $token = $this->getServiceAccountAccessToken();
        $spreadsheetId = $this->getSpreadsheetId();
        $sheetName = $this->getSheetName();
        $startRow = $this->getHeaderRow() + 1;

        $existingRows = $this->readViaServiceAccount();
        $targetRow = $rowPayload['sheet_row'] ? (int) $rowPayload['sheet_row'] : null;
        $targetNo = trim((string) ($rowPayload['sheet_member_no'] ?? ''));

        if ($targetRow === null && $targetNo !== '') {
            foreach ($existingRows as $existing) {
                if ($existing['no_member'] === $targetNo) {
                    $targetRow = $existing['row_number'];
                    break;
                }
            }
        }

        $isNewBlankSlot = false;
        if ($targetRow === null && !empty($rowPayload['auto_assign_no'])) {
            $maxNumeric = 0;
            foreach ($existingRows as $existing) {
                if (ctype_digit($existing['no_member'])) {
                    $maxNumeric = max($maxNumeric, (int) $existing['no_member']);
                }
                if ($existing['full_name'] === '' && $existing['no_member'] !== '' && $targetRow === null) {
                    $targetRow = $existing['row_number'];
                    $targetNo = $existing['no_member'];
                    $isNewBlankSlot = true;
                }
            }
            if ($targetRow === null) {
                $targetNo = str_pad((string) ($maxNumeric + 1), 3, '0', STR_PAD_LEFT);
                $targetRow = $startRow + count($existingRows);
                $isNewBlankSlot = true;
            }
        } elseif ($targetRow === null) {
            $targetRow = $startRow + count($existingRows);
            $isNewBlankSlot = true;
        }

        if ($targetNo === '') {
            $targetNo = (string) ($rowPayload['member_code'] ?? '');
        }

        $data = [
            [
                'range' => "{$sheetName}!A{$targetRow}:C{$targetRow}",
                'values' => [[
                    (string) ($rowPayload['full_name'] ?? ''),
                    $targetNo,
                    (string) ($rowPayload['tanggal_aktif'] ?? ''),
                ]],
            ],
            [
                'range' => "{$sheetName}!F{$targetRow}:F{$targetRow}",
                'values' => [[
                    (string) ($rowPayload['phone'] ?? ''),
                ]],
            ],
        ];

        if ($isNewBlankSlot) {
            $data[] = [
                'range' => "{$sheetName}!D{$targetRow}:E{$targetRow}",
                'values' => [[
                    "=IF(C{$targetRow}=\"\",\"\",IF(C{$targetRow}>=TODAY(),\"Aktif\",\"Expired\"))",
                    "=IF(C{$targetRow}=\"\",\"\",C{$targetRow}-TODAY())",
                ]],
            ];
        }

        $response = $this->http(20)
            ->withToken($token)
            ->post("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values:batchUpdate", [
                'valueInputOption' => 'USER_ENTERED',
                'data' => $data,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Google Sheets API gagal menulis baris: ' . $response->body());
        }

        return [
            'ok' => true,
            'member_id' => $rowPayload['member_id'] ?? null,
            'sheet_row' => $targetRow,
            'sheet_member_no' => $targetNo,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function clearViaServiceAccount(?int $sheetRow, string $sheetMemberNo): array
    {
        $token = $this->getServiceAccountAccessToken();
        $spreadsheetId = $this->getSpreadsheetId();
        $sheetName = $this->getSheetName();

        if ($sheetRow === null && $sheetMemberNo !== '') {
            foreach ($this->readViaServiceAccount() as $existing) {
                if ($existing['no_member'] === $sheetMemberNo) {
                    $sheetRow = $existing['row_number'];
                    break;
                }
            }
        }

        if ($sheetRow === null) {
            return ['ok' => true, 'skipped' => true];
        }

        $range = rawurlencode("{$sheetName}!A{$sheetRow}:F{$sheetRow}");
        $response = $this->http(20)
            ->withToken($token)
            ->post("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}:clear");

        if (!$response->successful()) {
            throw new RuntimeException('Google Sheets API gagal menghapus baris: ' . $response->body());
        }

        return ['ok' => true, 'sheet_row' => $sheetRow];
    }

    protected function getServiceAccountAccessToken(): string
    {
        $credPath = $this->getCredentialsPath();
        if (!is_file($credPath)) {
            throw new RuntimeException('File Service Account JSON tidak ditemukan: ' . $credPath);
        }

        $cacheKey = 'google_sheets_sa_token_' . md5($credPath);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $creds = json_decode((string) file_get_contents($credPath), true);
        if (!is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            throw new RuntimeException('Format file Service Account JSON tidak valid.');
        }

        $now = time();
        $tokenUri = $creds['token_uri'] ?? 'https://oauth2.googleapis.com/token';

        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => $tokenUri,
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signingInput = "{$header}.{$claims}";
        $signature = '';
        if (!openssl_sign($signingInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani JWT Service Account.');
        }

        $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

        $response = $this->http(15)->asForm()->post($tokenUri, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal mendapatkan OAuth token Google: ' . $response->body());
        }

        $accessToken = (string) $response->json('access_token');
        if ($accessToken === '') {
            throw new RuntimeException('OAuth token Google kosong.');
        }

        Cache::put($cacheKey, $accessToken, now()->addMinutes(50));
        return $accessToken;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * @param array<int, mixed> $cols
     * @return array<string, mixed>
     */
    protected function mapColumnsToRow(int $rowNumber, array $cols): array
    {
        return [
            'row_number'    => $rowNumber,
            'full_name'     => trim((string) ($cols[0] ?? '')),
            'no_member'     => trim((string) ($cols[1] ?? '')),
            'tanggal_aktif' => trim((string) ($cols[2] ?? '')),
            'keterangan'    => trim((string) ($cols[3] ?? '')),
            'masa_aktif'    => trim((string) ($cols[4] ?? '')),
            'phone'         => trim((string) ($cols[5] ?? '')),
        ];
    }
}
