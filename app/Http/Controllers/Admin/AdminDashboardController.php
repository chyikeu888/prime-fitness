<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AdminDashboardController extends Controller
{
    public function __construct(protected GoogleSheetsService $sheets)
    {
    }

    public function index()
    {
        $syncWarning = null;

        if (!Cache::has('google_sheets_members_synced_recently')) {
            try {
                $this->sheets->syncFromSheets();
                Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));
            } catch (\Throwable $e) {
                Log::warning('Sinkronisasi otomatis Google Sheets pada Dashboard Admin gagal: ' . $e->getMessage());
                $syncWarning = 'Sinkronisasi Google Sheets sementara tidak tersedia: ' . $e->getMessage();
            }
        }

        $stats = [
            'total_active'   => Member::where('status', 'active')->count(),
            'expiring'       => Member::where('status', 'expiring')->count(),
            'checkins_today' => CheckIn::whereDate('checked_in_at', today())->count(),
            'expired'        => Member::where('status', 'expired')->count(),
            'unpaid'         => Member::where('payment_status', 'unpaid')->count(),
            'total_members'  => Member::count(),
            'pending'        => Member::where('status', 'pending')->count(),
        ];

        $recentMembers = Member::with('plan')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $plans = MembershipPlan::active()->orderBy('duration_months')->get();

        $recentPayments = Payment::with('member')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentMembers', 'plans', 'recentPayments', 'syncWarning'));
    }
}
