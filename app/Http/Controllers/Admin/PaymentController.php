<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\PersonalTrainer;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['member', 'plan', 'personalTrainer'])
            ->whereHas('member')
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
        $members  = Member::orderBy('full_name')->get();
        $plans    = MembershipPlan::active()->orderBy('duration_months')->get();
        $trainers = PersonalTrainer::active()->get();
        $memberId = $request->query('member_id');
        $preselectedMember = $memberId ? Member::with(['plan', 'personalTrainer'])->find($memberId) : null;
        return view('admin.payments.create', compact('members', 'plans', 'trainers', 'preselectedMember'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id'      => 'required|exists:members,id',
            'plan_id'        => 'nullable|exists:membership_plans,id',
            'pt_selection'   => 'nullable|string',
            'package_amount' => 'nullable|integer|min:0',
            'amount'         => 'required|integer|min:1',
            'status'         => 'required|in:paid,pending,cancelled',
            'method'         => 'required|in:cash,transfer,qris',
            'paid_at'        => 'nullable|date',
            'period_start'   => 'required|date',
            'period_end'     => 'required|date|after:period_start',
        ]);

        $pt = PersonalTrainer::parseSelection($data['pt_selection'] ?? 'none');
        unset($data['pt_selection']);

        $payment = DB::transaction(function () use ($data, $pt) {
            $member = Member::findOrFail($data['member_id']);
            $registrationFee = $member->shouldPayRegistrationFee() ? Member::REGISTRATION_FEE : 0;
            $ptAmount = $pt['price'];

            if (!empty($data['plan_id'])) {
                $plan = MembershipPlan::find($data['plan_id']);
                $packageAmount = $plan
                    ? ($member->category === 'student' ? $plan->student_price : $plan->general_price)
                    : ($data['package_amount'] ?? max(0, $data['amount'] - $registrationFee - $ptAmount));
                $totalAmount = $packageAmount + $registrationFee + $ptAmount;
            } else {
                $packageAmount = $data['package_amount'] ?? max(0, $data['amount'] - $registrationFee - $ptAmount);
                $totalAmount = $data['amount'];
                if ($totalAmount < ($registrationFee + $ptAmount)) {
                    $totalAmount = $packageAmount + $registrationFee + $ptAmount;
                }
            }

            $payment = Payment::create(array_merge($data, [
                'reference'           => Payment::generateReference(),
                'personal_trainer_id' => $pt['trainer_id'],
                'pt_sessions'         => $pt['sessions'],
                'pt_bonus_sessions'   => $pt['bonus_sessions'],
                'package_amount'      => $packageAmount,
                'registration_fee'    => $registrationFee,
                'pt_amount'           => $ptAmount,
                'amount'              => $totalAmount,
            ]));

            if ($data['status'] === 'paid') {
                $this->activateMemberForPayment($payment);
            }

            return $payment;
        });

        if ($data['status'] === 'paid') {
            $this->syncMemberToSheets($payment->member);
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

        if ($payment->personal_trainer_id) {
            $member->personal_trainer_id = $payment->personal_trainer_id;
            $member->pt_sessions = $payment->pt_sessions;
            $member->pt_bonus_sessions = (int) $payment->pt_bonus_sessions;
            $member->pt_sessions_used = 0;
        } elseif ($payment->plan_id !== null) {
            // Pembayaran paket baru tanpa PT ("Tidak Memakai PT")
            $member->personal_trainer_id = null;
            $member->pt_sessions = null;
            $member->pt_bonus_sessions = 0;
            $member->pt_sessions_used = 0;
        }

        if ($payment->registration_fee > 0 || $member->shouldPayRegistrationFee()) {
            $member->registration_fee_paid_at = $member->registration_fee_paid_at ?? now();
            $member->requires_registration_fee = false;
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
