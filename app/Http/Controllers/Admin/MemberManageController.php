<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Services\GoogleSheetsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MemberManageController extends Controller
{
    public function __construct(protected GoogleSheetsService $sheets)
    {
    }

    public function index(Request $request)
    {
        $syncWarning = null;

        // Sinkronisasi otomatis dari Google Sheets (throttle 30 detik agar paginasi & pencarian tetap cepat)
        if (!Cache::has('google_sheets_members_synced_recently')) {
            try {
                $this->sheets->syncFromSheets();
                Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));
            } catch (\Throwable $e) {
                Log::warning('Sinkronisasi otomatis Google Sheets gagal: ' . $e->getMessage());
                $syncWarning = 'Sinkronisasi Google Sheets sementara tidak tersedia: ' . $e->getMessage();
            }
        }

        $query = Member::with('plan');

        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $query->orderByRaw("CASE WHEN member_code != '' AND member_code NOT GLOB '*[^0-9]*' THEN 0 ELSE 1 END ASC")
                  ->orderByRaw('CAST(member_code AS INTEGER) ASC')
                  ->orderBy('id', 'asc');
        } else {
            $query->orderByRaw("CASE WHEN member_code REGEXP '^[0-9]+$' THEN 0 ELSE 1 END ASC")
                  ->orderByRaw('CAST(member_code AS UNSIGNED) ASC')
                  ->orderBy('id', 'asc');
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%$search%")
                  ->orWhere('member_code', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $members = $query->paginate(20)->withQueryString();
        return view('admin.members.index', compact('members', 'syncWarning'));
    }

    public function syncSheets()
    {
        try {
            $result = $this->sheets->syncFromSheets();
            Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));
            $archivedCount = $result['archived'] ?? 0;

            return redirect()->route('admin.members.index')
                ->with('success', "Sinkronisasi Google Sheets selesai: {$result['created']} baru, {$result['updated']} diperbarui, {$archivedCount} diarsipkan (total {$result['total_sheets']} baris).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.members.index')
                ->with('error', 'Gagal menyinkronkan Google Sheets: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $plans = MembershipPlan::active()->orderBy('duration_months')->get();
        return view('admin.members.create', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'      => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'email'          => 'nullable|email|unique:members,email',
            'category'       => 'required|in:student,general',
            'plan_id'        => 'required|exists:membership_plans,id',
            'start_date'     => 'required|date',
            'payment_status' => 'required|in:paid,unpaid',
            'notes'          => 'nullable|string',
            'birth_date'     => 'nullable|date',
            'address'        => 'nullable|string',
        ]);

        $plan = MembershipPlan::findOrFail($data['plan_id']);
        $start = Carbon::parse($data['start_date']);
        $end = $start->copy()->addMonths($plan->duration_months);

        $days = now()->diffInDays($end, false);
        if ($days <= 0) $status = 'expired';
        elseif ($days <= 7) $status = 'expiring';
        else $status = 'active';

        $temporaryPassword = Str::password(10, symbols: false);

        $member = Member::createWithSequentialCode(array_merge($data, [
            'password'    => Hash::make($temporaryPassword),
            'end_date'    => $end->toDateString(),
            'status'      => $status,
        ]));

        // Auto-create payment if paid
        if ($data['payment_status'] === 'paid') {
            $price = $data['category'] === 'student' ? $plan->student_price : $plan->general_price;
            Payment::create([
                'reference'    => Payment::generateReference(),
                'member_id'    => $member->id,
                'amount'       => $price,
                'status'       => 'paid',
                'method'       => 'cash',
                'paid_at'      => today(),
                'period_start' => $data['start_date'],
                'period_end'   => $end->toDateString(),
            ]);
        }

        try {
            $this->sheets->upsertMember($member);
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkronisasi member ke Google Sheets: ' . $e->getMessage());
        }

        return redirect()->route('admin.members.show', $member)
            ->with('success', "Member {$member->full_name} berhasil ditambahkan. Password sementara: {$temporaryPassword}");
    }

    public function show(Member $member)
    {
        $member->load(['plan', 'payments', 'checkIns' => fn($q) => $q->orderByDesc('checked_in_at')->limit(10)]);
        return view('admin.members.show', compact('member'));
    }

    public function edit(Member $member)
    {
        $plans = MembershipPlan::active()->orderBy('duration_months')->get();
        return view('admin.members.edit', compact('member', 'plans'));
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'full_name'      => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'email'          => 'nullable|email|unique:members,email,' . $member->id,
            'category'       => 'required|in:student,general',
            'plan_id'        => 'required|exists:membership_plans,id',
            'start_date'     => 'required|date',
            'end_date'       => 'required|date|after_or_equal:start_date',
            'status'         => 'required|in:active,expiring,expired,pending',
            'payment_status' => 'required|in:paid,unpaid',
            'notes'          => 'nullable|string',
            'birth_date'     => 'nullable|date',
            'address'        => 'nullable|string',
        ]);

        $member->update($data);

        try {
            $this->sheets->upsertMember($member->fresh());
        } catch (\Throwable $e) {
            Log::warning('Gagal memperbarui member di Google Sheets: ' . $e->getMessage());
        }

        return redirect()->route('admin.members.show', $member)
            ->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        $member->update([
            'archived_at' => now(),
        ]);

        return redirect()->route('admin.members.index')
            ->with('success', 'Member berhasil diarsipkan.');
    }

    public function checkin(Request $request, Member $member)
    {
        $access = $member->evaluateCheckInAccess();

        if (!$access['allowed']) {
            return back()->with('checkin_denied', [
                'reason_title' => $access['reason_title'],
                'reason_lines' => $access['reason_lines'],
                'member_name'  => $member->full_name,
                'member_code'  => $member->member_code,
            ]);
        }

        $member->checkIns()->create([
            'checked_in_at' => now(),
            'access_status' => 'allowed',
        ]);

        return back()->with('success', 'Check-in berhasil dicatat.');
    }
}
