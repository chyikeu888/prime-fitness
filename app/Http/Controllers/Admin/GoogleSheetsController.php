<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\SheetSyncLog;
use App\Models\SheetSyncSetting;
use App\Services\GoogleSheets\GoogleSheetsClient;
use App\Services\GoogleSheets\GoogleSheetsSyncService;
use Illuminate\Http\Request;

class GoogleSheetsController extends Controller
{
    public function index(GoogleSheetsClient $client)
    {
        $config = [
            'spreadsheet_id'   => $client->getSpreadsheetId(),
            'gid'              => $client->getGid(),
            'sheet_name'       => $client->getSheetName(),
            'header_row'       => $client->getHeaderRow(),
            'driver'           => $client->getDriver(),
            'webhook_url'      => $client->getWebhookUrl(),
            'webhook_secret'   => $client->getWebhookSecret(),
            'credentials_path' => $client->getCredentialsPath(),
            'auto_push'        => $client->isAutoPushEnabled(),
            'auto_pull'        => $client->isAutoPullEnabled(),
            'spreadsheet_url'  => $client->getSpreadsheetUrl(),
            'can_write'        => $client->canWrite(),
            'laravel_webhook'  => url('/webhooks/google-sheets'),
        ];

        $stats = [
            'total_members'  => Member::count(),
            'synced_members' => Member::whereNotNull('sheet_synced_at')->count(),
            'pending_push'   => Member::where(function ($q) {
                $q->whereNull('sheet_synced_at')
                    ->orWhereNull('sheet_row')
                    ->orWhereColumn('updated_at', '>', 'sheet_synced_at');
            })->count(),
            'last_sync'      => SheetSyncLog::where('status', 'success')->latest()->first()?->created_at,
        ];

        $logs = SheetSyncLog::latest()->limit(15)->get();
        $appsScriptCode = is_file(base_path('docs/google-apps-script.gs'))
            ? file_get_contents(base_path('docs/google-apps-script.gs'))
            : '';

        return view('admin.sheets.index', compact('config', 'stats', 'logs', 'appsScriptCode'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'spreadsheet_id'   => 'required|string|max:255',
            'gid'              => 'required|string|max:64',
            'sheet_name'       => 'required|string|max:120',
            'header_row'       => 'required|integer|min:1|max:50',
            'driver'           => 'required|in:apps_script,service_account,csv_only',
            'webhook_url'      => 'nullable|url|max:500',
            'webhook_secret'   => 'nullable|string|max:255',
            'credentials_path' => 'nullable|string|max:500',
            'auto_push'        => 'nullable|boolean',
            'auto_pull'        => 'nullable|boolean',
        ]);

        // Extract spreadsheet ID & gid automatically if user pasted a full Google Sheets URL
        if (preg_match('#/spreadsheets/d/([a-zA-Z0-9_-]+)#', $data['spreadsheet_id'], $m)) {
            $data['spreadsheet_id'] = $m[1];
        }
        if (preg_match('#gid=(\d+)#', $request->input('spreadsheet_id', ''), $gm)) {
            $data['gid'] = $gm[1];
        }

        SheetSyncSetting::setValue('spreadsheet_id', trim($data['spreadsheet_id']));
        SheetSyncSetting::setValue('gid', trim($data['gid']));
        SheetSyncSetting::setValue('sheet_name', trim($data['sheet_name']));
        SheetSyncSetting::setValue('header_row', (string) $data['header_row']);
        SheetSyncSetting::setValue('driver', $data['driver']);
        SheetSyncSetting::setValue('webhook_url', $data['webhook_url'] ?? '');
        SheetSyncSetting::setValue('webhook_secret', $data['webhook_secret'] ?? '');
        if (!empty($data['credentials_path'])) {
            SheetSyncSetting::setValue('credentials_path', trim($data['credentials_path']));
        }
        SheetSyncSetting::setValue('auto_push', $request->boolean('auto_push') ? '1' : '0');
        SheetSyncSetting::setValue('auto_pull', $request->boolean('auto_pull') ? '1' : '0');

        return back()->with('success', 'Pengaturan integrasi Google Sheets berhasil disimpan.');
    }

    public function pull(GoogleSheetsSyncService $syncService)
    {
        try {
            $result = $syncService->pullFromSheet();
            return back()->with('success', $result['message']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menarik data dari Sheet: ' . $e->getMessage());
        }
    }

    public function push(GoogleSheetsSyncService $syncService)
    {
        try {
            if (!$syncService->getClient()->canWrite()) {
                return back()->with('error', 'Mode tulis ke Sheet belum dikonfigurasi. Isi URL Apps Script Web App atau Service Account JSON terlebih dahulu.');
            }
            $result = $syncService->pushAllToSheet();
            return back()->with('success', $result['message']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim data ke Sheet: ' . $e->getMessage());
        }
    }

    public function sync(GoogleSheetsSyncService $syncService)
    {
        try {
            $result = $syncService->syncTwoWay();
            return back()->with('success', $result['message']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Sinkronisasi dua arah gagal: ' . $e->getMessage());
        }
    }

    public function test(GoogleSheetsClient $client)
    {
        try {
            $rows = $client->fetchSheetRows();
            $nonEmpty = count(array_filter($rows, fn($r) => ($r['full_name'] ?? '') !== ''));
            $writeCheck = $client->testWriteConnection();

            $msg = "Baca Sheet OK ({$nonEmpty} member terbaca). ";
            $msg .= $writeCheck['ok']
                ? 'Tulis Sheet OK: ' . ($writeCheck['message'] ?? 'Siap')
                : 'Tulis Sheet belum aktif: ' . ($writeCheck['message'] ?? '');

            return back()->with($writeCheck['ok'] ? 'success' : 'error', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', 'Tes koneksi gagal: ' . $e->getMessage());
        }
    }
}
