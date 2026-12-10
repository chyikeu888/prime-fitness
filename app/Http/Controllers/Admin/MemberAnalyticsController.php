<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MemberAnalyticsController extends Controller
{
    public function __construct(protected GoogleSheetsService $sheets)
    {
    }

    public function index(Request $request)
    {
        $syncWarning = null;

        if (!Cache::has('google_sheets_members_synced_recently')) {
            try {
                $this->sheets->syncFromSheets();
                Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));
            } catch (\Throwable $e) {
                Log::warning('Sinkronisasi otomatis Google Sheets pada Analitik Member gagal: ' . $e->getMessage());
                $syncWarning = 'Sinkronisasi Google Sheets sementara tidak tersedia: ' . $e->getMessage();
            }
        }

        $today = now()->startOfDay();
        $members = Member::all(['id', 'end_date']);

        $activeSafeCount = 0;      // > 3 hari
        $expiringSoonCount = 0;    // 0 - 3 hari
        $recentlyExpiredCount = 0; // Lewat 1 - 5 hari
        $inactiveCount = 0;        // Lewat 6 - 20 hari
        $longExpiredCount = 0;     // Lewat > 20 hari
        $incompleteCount = 0;      // Tanggal berakhir kosong / tidak valid

        foreach ($members as $member) {
            if (!$member->end_date) {
                $incompleteCount++;
                continue;
            }

            $daysDiff = $today->diffInDays($member->end_date->copy()->startOfDay(), false);

            if ($daysDiff > 3) {
                $activeSafeCount++;
            } elseif ($daysDiff >= 0) {
                $expiringSoonCount++;
            } elseif ($daysDiff >= -5) {
                $recentlyExpiredCount++;
            } elseif ($daysDiff >= -20) {
                $inactiveCount++;
            } else {
                $longExpiredCount++;
            }
        }

        $totalMembers = $members->count();
        $activeCount = $activeSafeCount + $expiringSoonCount;
        $expiredCount = $recentlyExpiredCount + $inactiveCount + $longExpiredCount;

        $pct = fn (int $count): float => $totalMembers > 0
            ? round(($count / $totalMembers) * 100, 2)
            : 0.0;

        $activePercent = $pct($activeCount);
        $expiredPercent = $pct($expiredCount);

        $segments = [
            [
                'key'     => 'active',
                'label'   => 'Aktif',
                'criteria'=> '> 3 hari',
                'count'   => $activeSafeCount,
                'percent' => $pct($activeSafeCount),
                'color'   => '#10b981',
            ],
            [
                'key'     => 'expiring',
                'label'   => 'Segera Berakhir',
                'criteria'=> '0 – 3 hari',
                'count'   => $expiringSoonCount,
                'percent' => $pct($expiringSoonCount),
                'color'   => '#eab308',
            ],
            [
                'key'     => 'recent_expired',
                'label'   => 'Baru Expired',
                'criteria'=> 'Lewat 1 – 5 hari',
                'count'   => $recentlyExpiredCount,
                'percent' => $pct($recentlyExpiredCount),
                'color'   => '#f59e0b',
            ],
            [
                'key'     => 'inactive',
                'label'   => 'Tidak Aktif',
                'criteria'=> 'Lewat 6 – 20 hari',
                'count'   => $inactiveCount,
                'percent' => $pct($inactiveCount),
                'color'   => '#f97316',
            ],
            [
                'key'     => 'long_expired',
                'label'   => 'Expired Lama',
                'criteria'=> 'Lewat > 20 hari',
                'count'   => $longExpiredCount,
                'percent' => $pct($longExpiredCount),
                'color'   => '#ef4444',
            ],
        ];

        $followUps = [
            [
                'label'    => 'Segera Berakhir',
                'count'    => $expiringSoonCount,
                'criteria' => 'Sisa 0 – 3 hari',
                'action'   => 'Kirim pengingat perpanjangan',
                'priority' => 'TINGGI',
                'badge'    => 'high',
                'dot'      => '#eab308',
            ],
            [
                'label'    => 'Baru Expired',
                'count'    => $recentlyExpiredCount,
                'criteria' => 'Lewat 1 – 5 hari',
                'action'   => 'Hubungi member secara personal',
                'priority' => 'TINGGI',
                'badge'    => 'high',
                'dot'      => '#f59e0b',
            ],
            [
                'label'    => 'Tidak Aktif',
                'count'    => $inactiveCount,
                'criteria' => 'Lewat 6 – 20 hari',
                'action'   => 'Tawarkan promo perpanjangan',
                'priority' => 'SEDANG',
                'badge'    => 'medium',
                'dot'      => '#f97316',
            ],
            [
                'label'    => 'Expired Lama',
                'count'    => $longExpiredCount,
                'criteria' => 'Lewat > 20 hari',
                'action'   => 'Kampanye aktivasi kembali',
                'priority' => 'NORMAL',
                'badge'    => 'normal',
                'dot'      => '#ef4444',
            ],
        ];

        $categoryLabels = [
            'total'    => 'Total Member',
            'active'   => 'Member Aktif',
            'expired'  => 'Member Expired',
            'expiring' => 'Segera Berakhir (0–3 Hari)',
        ];

        $selectedCategory = $request->query('category');
        if (!array_key_exists((string) $selectedCategory, $categoryLabels)) {
            $selectedCategory = null;
        }

        $expiredDays = $request->query('expired_days');
        if ($selectedCategory !== 'expired' || !in_array($expiredDays, ['5', '20'], true)) {
            $expiredDays = null;
        }

        $expiringDays = $request->query('expiring_days');
        if ($selectedCategory !== 'expiring' || $expiringDays !== '3') {
            $expiringDays = null;
        }

        $search = trim((string) $request->query('search', ''));
        $filteredMembers = null;

        if ($selectedCategory !== null) {
            $todayDate = $today->toDateString();
            $expiringEndDate = $today->copy()->addDays(3)->toDateString();

            $listQuery = Member::query();

            if ($selectedCategory === 'active') {
                $listQuery->whereNotNull('end_date')
                    ->whereDate('end_date', '>=', $todayDate);
            } elseif ($selectedCategory === 'expired') {
                $listQuery->whereNotNull('end_date')
                    ->whereDate('end_date', '<', $todayDate);

                if ($expiredDays !== null) {
                    $listQuery->whereDate('end_date', $today->copy()->subDays((int) $expiredDays)->toDateString());
                }
            } elseif ($selectedCategory === 'expiring') {
                $listQuery->whereNotNull('end_date')
                    ->whereDate('end_date', '>=', $todayDate)
                    ->whereDate('end_date', '<=', $expiringEndDate);

                if ($expiringDays === '3') {
                    $listQuery->whereDate('end_date', $today->copy()->addDays(3)->toDateString());
                }
            }

            if ($search !== '') {
                $listQuery->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('member_code', 'like', "%{$search}%");
                });
            }

            if ($selectedCategory === 'expiring') {
                $listQuery->orderBy('end_date', 'asc');
            } elseif ($selectedCategory === 'expired') {
                $listQuery->orderBy('end_date', 'desc');
            }

            $driver = DB::connection()->getDriverName();
            if ($driver === 'sqlite') {
                $listQuery->orderByRaw("CASE WHEN member_code != '' AND member_code NOT GLOB '*[^0-9]*' THEN 0 ELSE 1 END ASC")
                          ->orderByRaw('CAST(member_code AS INTEGER) ASC')
                          ->orderBy('id', 'asc');
            } else {
                $listQuery->orderByRaw("CASE WHEN member_code REGEXP '^[0-9]+$' THEN 0 ELSE 1 END ASC")
                          ->orderByRaw('CAST(member_code AS UNSIGNED) ASC')
                          ->orderBy('id', 'asc');
            }

            $filteredMembers = $listQuery->paginate(15)->withQueryString()->fragment('daftar-member');
        }

        return view('admin.analytics.index', compact(
            'syncWarning',
            'totalMembers',
            'activeCount',
            'expiredCount',
            'expiringSoonCount',
            'incompleteCount',
            'activePercent',
            'expiredPercent',
            'segments',
            'followUps',
            'selectedCategory',
            'expiredDays',
            'expiringDays',
            'categoryLabels',
            'search',
            'filteredMembers'
        ));
    }

    public function sendReminder(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|integer|exists:members,id',
            'message'   => 'required|string|max:2000',
        ], [
            'member_id.required' => 'Data member tidak valid.',
            'member_id.exists'   => 'Member tidak ditemukan.',
            'message.required'   => 'Pesan reminder tidak boleh kosong.',
            'message.max'        => 'Pesan reminder maksimal 2000 karakter.',
        ]);

        $member = Member::findOrFail($validated['member_id']);

        if (!$member->end_date) {
            return back()->with('error', 'Tanggal berakhir member belum tersedia.');
        }

        $daysDiff = now()->startOfDay()->diffInDays($member->end_date->copy()->startOfDay(), false);
        if ($daysDiff > 3) {
            return back()->with('error', 'Reminder hanya dapat dikirim untuk member Segera Berakhir (0–3 hari) atau Member Expired.');
        }

        $phone = preg_replace('/[^0-9]/', '', (string) $member->phone);
        if ($phone === '' || strlen($phone) < 8) {
            return back()->with('error', "Nomor WhatsApp untuk {$member->full_name} tidak tersedia atau tidak valid.");
        }

        $token = trim((string) config('services.fonnte.token'));
        if ($token === '') {
            return back()->with('error', 'Token API Fonnte belum dikonfigurasi.');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->asForm()->timeout(15)->post('https://api.fonnte.com/send', [
                'target'      => $phone,
                'message'     => $validated['message'],
                'countryCode' => '62',
            ]);

            $body = $response->json();
            $isSuccess = $response->successful() && is_array($body) && ($body['status'] ?? false) === true;

            if ($isSuccess) {
                return back()->with('success', "Reminder WhatsApp berhasil dikirim ke {$member->full_name} ({$member->phone}).");
            }

            $reason = is_array($body)
                ? ($body['reason'] ?? $body['detail'] ?? 'Gagal mengirim pesan melalui Fonnte.')
                : 'Respons Fonnte tidak valid.';

            Log::warning('Gagal mengirim reminder WhatsApp via Fonnte.', [
                'member_id'   => $member->id,
                'http_status' => $response->status(),
                'reason'      => $reason,
            ]);

            return back()->with('error', "Gagal mengirim reminder WhatsApp ke {$member->full_name}: {$reason}");
        } catch (\Throwable $e) {
            Log::error('Exception saat menghubungi API Fonnte.', [
                'member_id' => $member->id,
                'error'     => $e->getMessage(),
            ]);

            return back()->with('error', 'Terjadi kesalahan koneksi saat menghubungi API Fonnte.');
        }
    }
}
