<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Services\GoogleSheetsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with('member')->orderByDesc('created_at');

        if ($search = $request->input('search')) {
            $query->whereHas('member', fn($q) => $q->where('full_name', 'like', "%$search%")
                ->orWhere('member_code', 'like', "%$search%"))
                ->orWhere('reference', 'like', "%$search%");
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $payments = $query->paginate(20)->withQueryString();
        return view('admin.payments.index', compact('payments'));
    }

    public function create(Request $request)
    {
        $members = Member::orderBy('full_name')->get();
        $plans   = MembershipPlan::active()->orderBy('duration_months')->get();
        $memberId = $request->query('member_id');
        $preselectedMember = $memberId ? Member::with('plan')->find($memberId) : null;
        return view('admin.payments.create', compact('members', 'plans', 'preselectedMember'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id'    => 'required|exists:members,id',
            'amount'       => 'required|integer|min:1',
            'status'       => 'required|in:paid,pending,cancelled',
            'method'       => 'required|in:cash,transfer,qris',
            'paid_at'      => 'nullable|date',
            'period_start' => 'required|date',
            'period_end'   => 'required|date|after:period_start',
        ]);

        $payment = Payment::create(array_merge($data, [
            'reference' => Payment::generateReference(),
        ]));

        // Update member dates if paid
        if ($data['status'] === 'paid') {
            $member = Member::find($data['member_id']);
            $member->start_date     = $data['period_start'];
            $member->end_date       = $data['period_end'];
            $member->payment_status = 'paid';
            $member->updateMembershipStatus();
            $member->save();

            try {
                app(GoogleSheetsService::class)->upsertMember($member->fresh());
            } catch (\Throwable $e) {
                Log::warning('Gagal memperbarui Google Sheets setelah pembayaran: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();
        return back()->with('success', 'Pembayaran dihapus.');
    }
}
