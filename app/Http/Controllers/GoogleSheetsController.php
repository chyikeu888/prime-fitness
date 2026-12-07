<?php

namespace App\Http\Controllers;

use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Throwable;

class GoogleSheetsController extends Controller
{
    public function index(Request $request, GoogleSheetsService $sheets)
    {
        $range = $request->query('range', config('services.google_sheets.default_range'));
        $diagnostics = $sheets->getCredentialsDiagnostics();

        $result = null;
        $error = null;

        try {
            $result = $sheets->readRange($range);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        if ($request->wantsJson() || $request->query('format') === 'json') {
            if ($error !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $error,
                    'diagnostics' => [
                        'spreadsheet_id' => config('services.google_sheets.spreadsheet_id'),
                        'credentials_exists' => $diagnostics['exists'],
                        'credentials_valid' => $diagnostics['valid'],
                        'credentials_path' => config('services.google_sheets.credentials_path'),
                        'service_account_email' => $diagnostics['client_email'],
                    ],
                ], 422);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        }

        return view('google-sheets.index', [
            'result' => $result,
            'error' => $error,
            'range' => $range,
            'diagnostics' => $diagnostics,
            'spreadsheetId' => config('services.google_sheets.spreadsheet_id'),
            'configuredPath' => config('services.google_sheets.credentials_path'),
        ]);
    }
}
