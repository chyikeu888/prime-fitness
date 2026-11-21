<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_active'   => Member::where('status', 'active')->count(),
            'expiring'       => Member::where('status', 'expiring')->count(),
            'checkins_today' => CheckIn::whereDate('checked_in_at', today())->count(),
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

        return view('admin.dashboard', compact('stats', 'recentMembers', 'plans', 'recentPayments'));
    }
}
