<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
<<<<<<< Updated upstream
use Carbon\Carbon;
use Illuminate\Http\Request;
=======
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
>>>>>>> Stashed changes

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['member', 'plan'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('member', fn ($mq) => $mq->where('full_name', 'like', "%$search%")
                    ->orWhere('member_code', 'like', "%$search%"))
                    ->orWhere('reference', 'like', "%$search%");
            });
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
            'plan_id'      => 'nullable|exists:membership_plans,id',
            'amount'       => 'required|integer|min:1',
            'status'       => 'required|in:paid,pending,cancelled',
            'method'       => 'required|in:cash,transfer,qris',
            'paid_at'      => 'nullable|date',
            'period_start' => 'required|date',
            'period_end'   => 'required|date|after:period_start',
        ]);

        $payment = DB::transaction(function () use ($data) {
            $payment = Payment::create(array_merge($data, [
                'reference' => Payment::generateReference(),
            ]));

<<<<<<< Updated upstream
        // Update member dates if paid
        if ($data['status'] === 'paid') {
            $member = Member::find($data['member_id']);
            $member->start_date     = $data['period_start'];
            $member->end_date       = $data['period_end'];
            $member->payment_status = 'paid';
            $member->updateMembershipStatus();
            $member->save();
=======
            if ($data['status'] === 'paid') {
                $this->activateMemberForPayment($payment);
            }

            return $payment;
        });

        if ($data['status'] === 'paid') {
            $this->syncMemberToSheets($payment->member);
>>>>>>> Stashed changes
        }

        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function approve(Payment $payment)
    {
        if ($payment->status === 'paid') {
            return back()->with('success', 'Pembayaran ini sudah berstatus lunas.');
        }

        if ($payment->status === 'cancelled') {
            return back()->with('error', 'Pembayaran yang dibatalkan tidak dapat dikonfirmasi.');
        }

        DB::transaction(function () use ($payment) {
            $payment->status = 'paid';
            $payment->paid_at = $payment->paid_at ?? today();
            $payment->save();

            $this->activateMemberForPayment($payment);
        });

        $this->syncMemberToSheets($payment->member);

        return back()->with('success', 'Pembayaran (' . $payment->method_label . ') dikonfirmasi lunas dan status membership diperbarui.');
    }

    public function cancel(Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Hanya pembayaran berstatus menunggu yang dapat dibatalkan.');
        }

        $payment->update([
            'status' => 'cancelled',
        ]);

        return back()->with('success', 'Pembayaran berhasil dibatalkan.');
    }

    public function proof(Payment $payment)
    {
        if (!$payment->proof_path || !Storage::disk('public')->exists($payment->proof_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($payment->proof_path);
    }

    public function uploadProof(Request $request, Payment $payment)
    {
        $request->validate([
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'payment_proof.required' => 'Pilih atau ambil foto bukti pembayaran terlebih dahulu.',
            'payment_proof.image'    => 'Bukti pembayaran harus berupa file gambar.',
            'payment_proof.mimes'    => 'Format bukti harus JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max'      => 'Ukuran foto bukti maksimal 5 MB.',
        ]);

        if ($payment->proof_path && Storage::disk('public')->exists($payment->proof_path)) {
            Storage::disk('public')->delete($payment->proof_path);
        }

        $path = $request->file('payment_proof')->store('payment-proofs', 'public');
        $payment->update([
            'proof_path'        => $path,
            'proof_uploaded_at' => now(),
        ]);

        return back()->with('success', 'Foto bukti pembayaran berhasil disimpan ke riwayat pembayaran.');
    }

    public function destroy(Payment $payment)
    {
        if ($payment->proof_path && Storage::disk('public')->exists($payment->proof_path)) {
            Storage::disk('public')->delete($payment->proof_path);
        }

        $payment->delete();
        return back()->with('success', 'Pembayaran dihapus.');
    }

    protected function activateMemberForPayment(Payment $payment): void
    {
        $member = $payment->member()->first();
        if (!$member) {
            return;
        }

        if ($payment->plan_id) {
            $member->plan_id = $payment->plan_id;
        }

        $member->start_date = $payment->period_start;
        $member->end_date = $payment->period_end;
        $member->payment_status = 'paid';
        $member->updateMembershipStatus();
        $member->save();
    }

    protected function syncMemberToSheets(?Member $member): void
    {
        if (!$member) {
            return;
        }

        try {
            app(GoogleSheetsService::class)->upsertMember($member->fresh());
        } catch (\Throwable $e) {
            Log::warning('Gagal memperbarui Google Sheets setelah pembayaran: ' . $e->getMessage());
        }
    }
}
