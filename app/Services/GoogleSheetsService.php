<?php

namespace App\Services;

use Google\Client;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Sheets;
use RuntimeException;

class GoogleSheetsService
{
    private ?Sheets $sheetsService = null;
    private ?string $serviceAccountEmail = null;

    /**
     * Resolve the configured Service Account JSON file path.
     */
    public function resolveCredentialsPath(): string
    {
        $configuredPath = (string) config('services.google_sheets.credentials_path', 'storage/app/google/credentials.json');

        if ($configuredPath === '') {
            return storage_path('app/google/credentials.json');
        }

        // Handle Windows drive paths (e.g. C:\...) and POSIX absolute paths (/...)
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $configuredPath) === 1) {
            $resolved = $configuredPath;
        } else {
            $resolved = base_path($configuredPath);
        }

        // Fallback when Windows hides .json extension (e.g., "credentials" instead of "credentials.json")
        if (!is_file($resolved) && str_ends_with(strtolower($resolved), '.json')) {
            $withoutExtension = substr($resolved, 0, -5);
            if (is_file($withoutExtension)) {
                return $withoutExtension;
            }
        }

        return $resolved;
    }

    /**
     * Normalize and validate the Spreadsheet ID from config/env.
     */
    public function getSpreadsheetId(): string
    {
        $raw = trim((string) config('services.google_sheets.spreadsheet_id', ''));

        if ($raw === '') {
            throw new RuntimeException('GOOGLE_SHEETS_SPREADSHEET_ID belum diisi di file .env.');
        }

        // Allow pasting full Google Sheets URL by extracting the /d/{id} segment safely
        if (preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $raw, $matches) === 1) {
            return $matches[1];
        }

        return $raw;
    }

    /**
     * Read Service Account metadata from credentials.json without exposing private keys.
     */
    public function getCredentialsDiagnostics(): array
    {
        $path = $this->resolveCredentialsPath();
        $exists = is_file($path);

        if (!$exists) {
            return [
                'exists' => false,
                'valid' => false,
                'path' => $path,
                'client_email' => null,
                'project_id' => null,
                'error' => "File kredensial tidak ditemukan di: {$path}",
            ];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return [
                'exists' => true,
                'valid' => false,
                'path' => $path,
                'client_email' => null,
                'project_id' => null,
                'error' => 'File kredensial bukan JSON yang valid.',
            ];
        }

        $type = $decoded['type'] ?? null;
        $clientEmail = $decoded['client_email'] ?? null;
        $privateKey = $decoded['private_key'] ?? null;
        $projectId = $decoded['project_id'] ?? null;

        if ($type !== 'service_account' || !$clientEmail || !$privateKey) {
            return [
                'exists' => true,
                'valid' => false,
                'path' => $path,
                'client_email' => $clientEmail,
                'project_id' => $projectId,
                'error' => 'File kredensial bukan format Service Account JSON yang valid (pastikan type = service_account, client_email, dan private_key tersedia).',
            ];
        }

        $this->serviceAccountEmail = $clientEmail;

        return [
            'exists' => true,
            'valid' => true,
            'path' => $path,
            'client_email' => $clientEmail,
            'project_id' => $projectId,
            'error' => null,
        ];
    }

    /**
     * Build and cache an authenticated Google Sheets API client.
     */
    protected function client(): Sheets
    {
        if ($this->sheetsService !== null) {
            return $this->sheetsService;
        }

        $diagnostics = $this->getCredentialsDiagnostics();
        if (!$diagnostics['valid']) {
            throw new RuntimeException($diagnostics['error']);
        }

        $client = new Client();
        $client->setApplicationName(config('app.name', 'PrimeFitness') . ' Google Sheets');
        $client->setScopes([Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig($diagnostics['path']);

        $this->sheetsService = new Sheets($client);

        return $this->sheetsService;
    }

    /**
     * Read spreadsheet metadata and sheet tab names.
     */
    public function getSpreadsheetMetadata(): array
    {
        $spreadsheetId = $this->getSpreadsheetId();

        try {
            $spreadsheet = $this->client()->spreadsheets->get($spreadsheetId, [
                'fields' => 'properties.title,sheets.properties(sheetId,title,index,gridProperties)',
            ]);
        } catch (GoogleServiceException $e) {
            throw new RuntimeException($this->formatGoogleException($e), $e->getCode(), $e);
        }

        $sheets = [];
        foreach ($spreadsheet->getSheets() as $sheet) {
            $props = $sheet->getProperties();
            $sheets[] = [
                'id' => $props->getSheetId(),
                'title' => $props->getTitle(),
                'index' => $props->getIndex(),
            ];
        }

        return [
            'spreadsheet_id' => $spreadsheetId,
            'spreadsheet_title' => $spreadsheet->getProperties()?->getTitle() ?? 'Untitled Spreadsheet',
            'sheets' => $sheets,
        ];
    }

    /**
     * Read rows from a Google Spreadsheet range.
     */
    public function readRange(?string $range = null): array
    {
        $metadata = $this->getSpreadsheetMetadata();
        $spreadsheetId = $metadata['spreadsheet_id'];

        $targetRange = trim((string) ($range ?: config('services.google_sheets.default_range', '')));
        $firstSheetTitle = $metadata['sheets'][0]['title'] ?? 'Sheet1';
        $sheetTitles = array_column($metadata['sheets'], 'title');

        if ($targetRange === '') {
            $targetRange = $this->formatSheetRange($firstSheetTitle);
        } elseif ($range === null && str_contains($targetRange, '!')) {
            $requestedSheet = trim(explode('!', $targetRange, 2)[0], "'\" ");
            if ($sheetTitles !== [] && !in_array($requestedSheet, $sheetTitles, true)) {
                $targetRange = $this->formatSheetRange($firstSheetTitle);
            }
        }

        try {
            $response = $this->client()->spreadsheets_values->get($spreadsheetId, $targetRange);
        } catch (GoogleServiceException $e) {
            throw new RuntimeException($this->formatGoogleException($e), $e->getCode(), $e);
        }

        $rawValues = $response->getValues() ?? [];
        $nonEmptyValues = array_values(array_filter(
            $rawValues,
            fn (array $row) => count(array_filter($row, fn ($cell) => trim((string) $cell) !== '')) > 0
        ));

        $headers = $nonEmptyValues[0] ?? [];
        $rows = count($nonEmptyValues) > 1 ? array_slice($nonEmptyValues, 1) : [];
        $columnCount = $nonEmptyValues !== []
            ? max(array_map('count', $nonEmptyValues))
            : 0;

        for ($i = count($headers); $i < $columnCount; $i++) {
            $headers[] = 'Kolom ' . ($i + 1);
        }

        return [
            'spreadsheet_id' => $spreadsheetId,
            'spreadsheet_title' => $metadata['spreadsheet_title'],
            'sheets' => $metadata['sheets'],
            'range' => $response->getRange() ?? $targetRange,
            'headers' => $headers,
            'rows' => $rows,
            'raw_values' => $rawValues,
            'total_rows' => count($nonEmptyValues),
        ];
    }

    private function formatSheetRange(string $sheetTitle, string $cells = 'A1:Z200'): string
    {
        $escaped = str_replace("'", "''", $sheetTitle);
        return "'{$escaped}'!{$cells}";
    }

    /**
     * Translate common Google API errors into clear actionable messages.
     */
    private function formatGoogleException(GoogleServiceException $e): string
    {
        $code = $e->getCode();
        $message = $e->getMessage();
        $emailHint = $this->serviceAccountEmail ? " ({$this->serviceAccountEmail})" : '';

        if ($code === 403 && str_contains($message, 'has not been used in project')) {
            return 'Google Sheets API belum diaktifkan di Google Cloud Console untuk project Service Account ini. Aktifkan "Google Sheets API" lalu coba lagi.';
        }

        if ($code === 403) {
            return "Akses ditolak (403). Pastikan Google Spreadsheet sudah di-Share (Viewer/Editor) ke email Service Account{$emailHint}.";
        }

        if ($code === 404) {
            return 'Spreadsheet tidak ditemukan (404). Periksa kembali GOOGLE_SHEETS_SPREADSHEET_ID di file .env.';
        }

        return "Gagal mengakses Google Sheets API ({$code}): {$message}";
    }
}
