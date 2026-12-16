<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipAddon;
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
        $filterKeys = ['search', 'status', 'package_type', 'day_of_week', 'day', 'month', 'year'];

        if ($request->boolean('reset')) {
            $request->session()->forget('admin_payments_filters');
            return redirect()->route('admin.payments.index');
        }

        if ($request->hasAny($filterKeys)) {
            $filters = [];
            foreach ($filterKeys as $key) {
                $val = trim((string) $request->input($key, ''));
                if ($val !== '') {
                    $filters[$key] = $val;
                }
            }

            if (!empty($filters)) {
                $request->session()->put('admin_payments_filters', $filters);
            } else {
                $request->session()->forget('admin_payments_filters');
            }
        } else {
            $filters = (array) $request->session()->get('admin_payments_filters', []);
        }

        $query = Payment::with(['member', 'plan', 'personalTrainer'])
            ->whereHas('member')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))
            ->orderByDesc('id');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('member', fn ($mq) => $mq->where('full_name', 'like', "%$search%")
                    ->orWhere('member_code', 'like', "%$search%"))
                    ->orWhereHas('plan', fn ($pq) => $pq->where('name', 'like', "%$search%"))
                    ->orWhereHas('personalTrainer', fn ($tq) => $tq->where('name', 'like', "%$search%")
                        ->orWhere('short_name', 'like', "%$search%"))
                    ->orWhere('reference', 'like', "%$search%");
            });
        }

        if (!empty($filters['status'])) {
            $status = $filters['status'];
            if (in_array($status, ['paid', 'pending', 'cancelled'], true)) {
                $query->where('status', $status);
            } elseif ($status === 'membership_only') {
                $query->whereNull('personal_trainer_id');
            } elseif ($status === 'with_pt') {
                $query->whereNotNull('personal_trainer_id');
            }
        }

        if (!empty($filters['package_type'])) {
            if ($filters['package_type'] === 'membership_only') {
                $query->whereNull('personal_trainer_id');
            } elseif ($filters['package_type'] === 'with_pt') {
                $query->whereNotNull('personal_trainer_id');
            }
        }

        $driver = DB::connection()->getDriverName();
        $dateExpr = 'COALESCE(paid_at, created_at)';

        if (!empty($filters['year']) && is_numeric($filters['year'])) {
            $year = (int) $filters['year'];
            if ($driver === 'sqlite') {
                $query->whereRaw("CAST(strftime('%Y', {$dateExpr}) AS INTEGER) = ?", [$year]);
            } else {
                $query->whereRaw("YEAR({$dateExpr}) = ?", [$year]);
            }
        }

        if (!empty($filters['month']) && is_numeric($filters['month'])) {
            $month = (int) $filters['month'];
            if ($month >= 1 && $month <= 12) {
                if ($driver === 'sqlite') {
                    $query->whereRaw("CAST(strftime('%m', {$dateExpr}) AS INTEGER) = ?", [$month]);
                } else {
                    $query->whereRaw("MONTH({$dateExpr}) = ?", [$month]);
                }
            }
        }

        if (!empty($filters['day']) && is_numeric($filters['day'])) {
            $day = (int) $filters['day'];
            if ($day >= 1 && $day <= 31) {
                if ($driver === 'sqlite') {
                    $query->whereRaw("CAST(strftime('%d', {$dateExpr}) AS INTEGER) = ?", [$day]);
                } else {
                    $query->whereRaw("DAY({$dateExpr}) = ?", [$day]);
                }
            }
        }

        if (!empty($filters['day_of_week']) && is_numeric($filters['day_of_week'])) {
            $isoDow = (int) $filters['day_of_week']; // 1 (Senin) .. 7 (Minggu)
            if ($isoDow >= 1 && $isoDow <= 7) {
                if ($driver === 'sqlite') {
                    $sqliteDow = $isoDow === 7 ? 0 : $isoDow;
                    $query->whereRaw("CAST(strftime('%w', {$dateExpr}) AS INTEGER) = ?", [$sqliteDow]);
                } else {
                    $mysqlDow = $isoDow === 7 ? 1 : ($isoDow + 1);
                    $query->whereRaw("DAYOFWEEK({$dateExpr}) = ?", [$mysqlDow]);
                }
            }
        }

        $summaryRows = (clone $query)->get(['id', 'package_amount', 'registration_fee', 'additional_card_fee', 'pt_amount', 'pt_penalty_amount', 'amount']);
        $summary = [
            'count'                 => $summaryRows->count(),
            'package_total'         => $summaryRows->sum(fn ($p) => $p->effective_package_amount),
            'registration_total'    => $summaryRows->sum(fn ($p) => (int) $p->registration_fee),
            'additional_card_total' => $summaryRows->sum(fn ($p) => (int) $p->additional_card_fee),
            'membership_total'      => $summaryRows->sum(fn ($p) => $p->effective_package_amount + (int) $p->registration_fee + (int) $p->additional_card_fee),
            'pt_base_total'         => $summaryRows->sum(fn ($p) => (int) $p->pt_amount),
            'pt_penalty_total'      => $summaryRows->sum(fn ($p) => (int) $p->pt_penalty_amount),
            'pt_total'              => $summaryRows->sum(fn ($p) => (int) $p->pt_amount + (int) $p->pt_penalty_amount),
            'grand_total'           => $summaryRows->sum(fn ($p) => (int) $p->amount),
        ];

        $yearExpr = $driver === 'sqlite'
            ? "CAST(strftime('%Y', {$dateExpr}) AS INTEGER)"
            : "YEAR({$dateExpr})";

        $availableYears = Payment::query()
            ->selectRaw("{$yearExpr} as y")
            ->distinct()
            ->pluck('y')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        $payments = $query->paginate(20)->appends($filters);

        return view('admin.payments.index', compact('payments', 'filters', 'summary', 'availableYears'));
    }

    public function create(Request $request)
    {
        $members  = Member::with('personalTrainer')->orderBy('full_name')->get();
        $plans    = MembershipPlan::active()->orderBy('duration_months')->get();
        $trainers = PersonalTrainer::active()->get();
        $additionalCardAddon = MembershipAddon::additionalNewCard();
        $memberId = $request->query('member_id');
        $preselectedMember = $memberId ? Member::with(['plan', 'personalTrainer'])->find($memberId) : null;
        return view('admin.payments.create', compact('members', 'plans', 'trainers', 'additionalCardAddon', 'preselectedMember'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id'           => 'required|exists:members,id',
            'plan_id'             => 'nullable|exists:membership_plans,id',
            'pt_selection'        => 'nullable|string',
            'additional_new_card' => 'nullable|boolean',
            'package_amount'      => 'nullable|integer|min:0',
            'amount'              => 'required|integer|min:1',
            'status'              => 'required|in:paid,pending,cancelled',
            'method'              => 'required|in:cash,transfer,qris',
            'paid_at'             => 'nullable|date',
            'period_start'        => 'required|date',
            'period_end'          => 'required|date|after:period_start',
        ]);

        $rawPtSelection = trim((string) ($data['pt_selection'] ?? 'none'));
        $useAdditionalCard = $request->boolean('additional_new_card');
        unset($data['pt_selection'], $data['additional_new_card']);

        $payment = DB::transaction(function () use ($data, $rawPtSelection, $useAdditionalCard) {
            $member = Member::with('personalTrainer')->findOrFail($data['member_id']);
            $registrationFee = $member->shouldPayRegistrationFee() ? Member::REGISTRATION_FEE : 0;
            $additionalCardAddon = MembershipAddon::additionalNewCard();
            $additionalCardFee = ($useAdditionalCard && $additionalCardAddon->is_active)
                ? (int) $additionalCardAddon->price
                : 0;

            $ptPenaltyAmount = 0;
            if ($rawPtSelection === 'reactivate' && $member->personalTrainer && $member->pt_sessions) {
                $pt = [
                    'trainer_id'     => $member->personal_trainer_id,
                    'sessions'       => (int) $member->pt_sessions,
                    'bonus_sessions' => (int) $member->pt_bonus_sessions,
                    'expiry_days'    => $member->pt_package_expiry_days,
                    'price'          => 0,
                ];
                $ptPenaltyAmount = $member->pt_reactivation_penalty;
            } else {
                $pt = PersonalTrainer::parseSelection($rawPtSelection);
                if ($pt['trainer_id'] !== null && $member->is_pt_expired) {
                    $ptPenaltyAmount = $member->pt_reactivation_penalty;
                }
            }

            $ptAmount = $pt['price'];

            if (!empty($data['plan_id'])) {
                $plan = MembershipPlan::find($data['plan_id']);
                $packageAmount = $plan
                    ? ($member->category === 'student' ? $plan->student_price : $plan->general_price)
                    : ($data['package_amount'] ?? max(0, $data['amount'] - $registrationFee - $additionalCardFee - $ptAmount - $ptPenaltyAmount));
                $totalAmount = $packageAmount + $registrationFee + $additionalCardFee + $ptAmount + $ptPenaltyAmount;
            } else {
                $packageAmount = $data['package_amount'] ?? max(0, $data['amount'] - $registrationFee - $additionalCardFee - $ptAmount - $ptPenaltyAmount);
                $totalAmount = $data['amount'];
                if ($totalAmount < ($registrationFee + $additionalCardFee + $ptAmount + $ptPenaltyAmount)) {
                    $totalAmount = $packageAmount + $registrationFee + $additionalCardFee + $ptAmount + $ptPenaltyAmount;
                }
            }

            $payment = Payment::create(array_merge($data, [
                'reference'           => Payment::generateReference(),
                'personal_trainer_id' => $pt['trainer_id'],
                'pt_sessions'         => $pt['sessions'],
                'pt_bonus_sessions'   => $pt['bonus_sessions'],
                'pt_expiry_days'      => $pt['expiry_days'] ?: null,
                'package_amount'      => $packageAmount,
                'registration_fee'    => $registrationFee,
                'additional_card_fee' => $additionalCardFee,
                'pt_amount'           => $ptAmount,
                'pt_penalty_amount'   => $ptPenaltyAmount,
                'amount'              => $totalAmount,
                'paid_at'             => $data['status'] === 'paid'
                    ? ($data['paid_at'] ?? today()->toDateString())
                    : ($data['paid_at'] ?? null),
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
            $isReactivationOnly = (int) $payment->pt_amount === 0
                && (int) $member->personal_trainer_id === (int) $payment->personal_trainer_id;

            $expiryDays = (int) ($payment->pt_expiry_days ?: PersonalTrainer::defaultExpiryDaysForSessions((int) $payment->pt_sessions));
            $ptStart = today();

            $member->personal_trainer_id = $payment->personal_trainer_id;
            $member->pt_sessions = $payment->pt_sessions;
            $member->pt_bonus_sessions = (int) $payment->pt_bonus_sessions;
            if (!$isReactivationOnly) {
                $member->pt_sessions_used = 0;
            }
            $member->pt_started_at = $ptStart;
            $member->pt_expires_at = $ptStart->copy()->addDays($expiryDays);
        } elseif ($payment->plan_id !== null) {
            // Pembayaran paket baru tanpa PT ("Tidak Memakai PT")
            $member->personal_trainer_id = null;
            $member->pt_sessions = null;
            $member->pt_bonus_sessions = 0;
            $member->pt_sessions_used = 0;
            $member->pt_started_at = null;
            $member->pt_expires_at = null;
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
