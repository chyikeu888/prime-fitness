<?php

namespace App\Http\Controllers;

use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Throwable;

class GoogleSheetsController extends Controller
{
    public function __construct(protected GoogleSheetsService $sheets)
    {
    }

    public function test()
    {
        return response()->json([
            'status'      => 'success',
            'message'     => 'Google Sheets berhasil terhubung!',
            'spreadsheet' => $this->sheets->getSpreadsheetTitle(),
        ]);
    }

    public function members(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $spreadsheetTitle = 'DAFTAR_MEMBER_PRIME_FITNESS';
        $sheetName = 'DAFTAR';
        $allMembers = [];
        $errorMessage = null;

        try {
            $data = $this->sheets->getMembers('DAFTAR');
            $spreadsheetTitle = $data['spreadsheet'];
            $sheetName = $data['sheet'];
            $allMembers = $data['members'];
        } catch (Throwable $e) {
            $errorMessage = 'Gagal membaca data dari Google Sheets: ' . $e->getMessage();
        }

        $stats = [
            'total'   => count($allMembers),
            'active'  => count(array_filter($allMembers, fn($m) => str_contains(strtolower($m['keterangan']), 'aktif') && !str_contains(strtolower($m['keterangan']), 'tidak'))),
            'expired' => count(array_filter($allMembers, fn($m) => str_contains(strtolower($m['keterangan']), 'expired'))),
        ];

        $members = array_values(array_filter($allMembers, function ($item) use ($search, $status) {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $item['nama'],
                    $item['no_member'],
                    $item['no_telephone'],
                    $item['keterangan'],
                ]));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            if ($status !== '') {
                if (mb_strtolower($item['keterangan']) !== mb_strtolower($status)) {
                    return false;
                }
            }

            return true;
        }));

        $statusOptions = array_values(array_unique(array_filter(array_map(
            fn($m) => $m['keterangan'],
            $allMembers
        ))));
        sort($statusOptions);

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json([
                'status'      => $errorMessage ? 'error' : 'success',
                'spreadsheet' => $spreadsheetTitle,
                'sheet'       => $sheetName,
                'total'       => count($members),
                'members'     => $members,
                'error'       => $errorMessage,
            ], $errorMessage ? 500 : 200);
        }

        return view('admin.sheets.members', compact(
            'members',
            'stats',
            'statusOptions',
            'spreadsheetTitle',
            'sheetName',
            'search',
            'status',
            'errorMessage'
        ));
    }
}
