<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MembershipAddon;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\PersonalTrainer;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MemberController extends Controller
{
    public function dashboard(Request $request)
    {
        $member = Auth::guard('member')->user();

        if (!Cache::has('google_sheets_members_synced_recently')) {
            try {
                app(GoogleSheetsService::class)->syncFromSheets();
                Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));
                $member = $member->fresh() ?? $member;
            } catch (\Throwable $e) {
                Log::warning('Sinkronisasi Google Sheets pada Dashboard Member gagal: ' . $e->getMessage());
            }
        }

        $member->load(['plan', 'personalTrainer']);
        $member->updateMembershipStatus();

        $muscle    = $request->query('muscle', 'Chest');
        $level     = $request->query('level', 'Beginner');
        $equipment = $request->query('equipment', 'Dumbbell');
        $type      = $request->query('type', 'Strength');

        if ($equipment === '' || strcasecmp($equipment, 'Semua Peralatan') === 0) {
            $equipment = 'all';
        }

        $apiUrl = rtrim((string) config('services.workout_api.url', 'http://127.0.0.1:8001'), '/');
        $equipmentByBodyPart = $this->datasetEquipmentByBodyPart();

        try {
            $optionsResponse = Http::timeout(3)->get($apiUrl . '/options');
            if ($optionsResponse->successful()) {
                $remoteMap = $optionsResponse->json('equipment_by_body_part');
                if (is_array($remoteMap) && !empty($remoteMap)) {
                    $equipmentByBodyPart = $remoteMap;
                }
            }
        } catch (\Throwable $e) {
            // Gunakan peta peralatan default dari dataset jika /options tidak terjangkau.
        }

        if (!array_key_exists($muscle, $equipmentByBodyPart)) {
            $muscle = 'Chest';
        }

        $availableEquipments = $equipmentByBodyPart[$muscle] ?? [];
        if ($equipment !== 'all' && !in_array($equipment, $availableEquipments, true)) {
            $equipment = 'all';
        }

        $workouts = [];
        $workoutError = null;
        $noResults = false;

        try {
            $response = Http::timeout(5)->post($apiUrl . '/recommend', [
                'body_part'      => $muscle,
                'level'          => $level,
                'equipment'      => $equipment === 'all' ? null : $equipment,
                'exercise_type'  => $type,
                'top_n'          => 5,
                'strict_filters' => true,
            ]);

            if ($response->successful()) {
                $items = $response->json('recommendations', []);
                foreach ($items as $item) {
                    $title = (string) ($item['exercise'] ?? '');
                    $itemType = (string) ($item['exercise_type'] ?? $type);
                    $workouts[] = [
                        'id'        => Str::slug($title),
                        'name'      => strtoupper($title),
                        'muscle'    => (string) ($item['target_muscle'] ?? $muscle),
                        'level'     => (string) ($item['level'] ?? $level),
                        'equipment' => (string) ($item['equipment'] ?? ''),
                        'type'      => $itemType,
                        'target'    => $this->resolveWorkoutTarget($itemType),
                    ];
                }

                if (empty($workouts)) {
                    $noResults = true;
                }
            } else {
                $workoutError = 'Gagal mengambil rekomendasi dari API Python (HTTP ' . $response->status() . '). Silakan coba lagi nanti.';
            }
        } catch (\Throwable $e) {
            $workoutError = 'Server rekomendasi Python belum aktif. Jalankan server API terlebih dahulu untuk melihat rekomendasi latihan.';
        }

        $membershipActionLabel = $member->getDashboardMembershipActionLabel();

        return view('member.dashboard', compact(
            'member',
            'membershipActionLabel',
            'workouts',
            'muscle',
            'level',
            'equipment',
            'type',
            'equipmentByBodyPart',
            'availableEquipments',
            'noResults',
            'workoutError'
        ));
    }

    private function resolveWorkoutTarget(string $type): string
    {
        return match ($type) {
            'Cardio'                                     => '20–30 menit',
            'Stretching'                                 => '3 set × 30 detik',
            'Powerlifting', 'Weightlifting', 'Strongman' => '4 set × 5–8 repetisi',
            default                                      => '3 set × 10–12 repetisi',
        };
    }

    private function datasetEquipmentByBodyPart(): array
    {
        return [
            'Upper Body' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine', 'Leg Press Machine', 'Lat Pulldown Machine', 'Row Machine', 'Chest Press Machine', 'Shoulder Press Machine', 'Pec Deck / Fly Machine', 'Calf Machine'],
            'Lower Body' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Hack Squat Machine', 'Leg Press Machine', 'Leg Extension Machine', 'Leg Curl Machine', 'Calf Machine'],
            'Biceps' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Machine', 'Smith Machine'],
            'Chest' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine', 'Chest Press Machine', 'Pec Deck / Fly Machine'],
            'Forearms' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells'],
            'Glutes' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine'],
            'Hamstrings' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Leg Extension Machine', 'Leg Curl Machine'],
            'Lats' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Lat Pulldown Machine', 'Row Machine'],
            'Lower Back' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine'],
            'Middle Back' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine', 'Lat Pulldown Machine', 'Row Machine'],
            'Triceps' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine'],
            'Shoulders' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'E-Z Curl Bar', 'Kettlebells', 'Machine', 'Smith Machine', 'Leg Press Machine', 'Shoulder Press Machine', 'Pec Deck / Fly Machine'],
            'Abdominals' => ['Bands', 'Barbell', 'Body Only', 'Cable', 'Dumbbell', 'Kettlebells', 'Machine', 'Smith Machine'],
        ];
    }

    public function payments(Request $request)
    {
        $member = Auth::guard('member')->user();
        $member->load(['plan', 'personalTrainer']);
        $member->updateMembershipStatus();

        $plans = MembershipPlan::active()->orderBy('duration_months')->get();
        $trainers = PersonalTrainer::active()->get();
        $payments = $member->payments()
            ->with(['plan', 'personalTrainer'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $pendingPayment = $payments->firstWhere('status', 'pending');

        $requestedPlanId = (int) $request->query('plan', 0);
        $selectedPlan = ($requestedPlanId > 0 ? $plans->firstWhere('id', $requestedPlanId) : null)
            ?? ($pendingPayment?->plan_id ? $plans->firstWhere('id', $pendingPayment->plan_id) : null)
            ?? ($member->plan_id ? $plans->firstWhere('id', $member->plan_id) : null)
            ?? $plans->first();

        $selectedPtSelection = 'none';
        if ($pendingPayment?->personal_trainer_id && $pendingPayment->pt_sessions) {
            $selectedPtSelection = ((int) $pendingPayment->pt_amount === 0 && (int) $member->personal_trainer_id === (int) $pendingPayment->personal_trainer_id)
                ? 'reactivate'
                : ($pendingPayment->personal_trainer_id . ':' . $pendingPayment->pt_sessions);
        } elseif (!$pendingPayment && $member->personal_trainer_id && $member->pt_sessions) {
            $selectedPtSelection = ($member->is_pt_expired && $member->pt_remaining_sessions > 0)
                ? 'reactivate'
                : ($member->personal_trainer_id . ':' . $member->pt_sessions);
        }

        $periodStart = ($member->end_date && $member->end_date->isFuture())
            ? $member->end_date->copy()->startOfDay()
            : today();

        $registrationFee = $member->shouldPayRegistrationFee() ? Member::REGISTRATION_FEE : 0;
        $additionalCardAddon = MembershipAddon::additionalNewCard();
        $ptOverdueDays = $member->pt_overdue_days;
        $ptPenaltyAmount = $member->pt_reactivation_penalty;

        return view('member.payments', compact(
            'member',
            'plans',
            'trainers',
            'payments',
            'pendingPayment',
            'selectedPlan',
            'selectedPtSelection',
            'periodStart',
            'registrationFee',
            'additionalCardAddon',
            'ptOverdueDays',
            'ptPenaltyAmount'
        ));
    }

    public function storePayment(Request $request)
    {
        $member = Auth::guard('member')->user();

        if ($member->payments()->where('status', 'pending')->exists()) {
            return redirect()->route('member.payments')
                ->with('error', 'Anda masih memiliki tagihan yang menunggu pembayaran. Silakan selesaikan atau batalkan tagihan tersebut terlebih dahulu.');
        }

        $validated = $request->validate([
            'plan_id'             => 'required|exists:membership_plans,id',
            'pt_selection'        => 'nullable|string',
            'additional_new_card' => 'nullable|boolean',
            'method'              => 'required|in:cash,qris',
        ], [
            'plan_id.required' => 'Pilih paket membership terlebih dahulu.',
            'plan_id.exists'   => 'Paket membership tidak ditemukan.',
            'method.required'  => 'Pilih metode pembayaran terlebih dahulu.',
            'method.in'        => 'Metode pembayaran harus Tunai atau QRIS.',
        ]);

        $member->load('personalTrainer');
        $plan = MembershipPlan::active()->findOrFail($validated['plan_id']);
        $rawPtSelection = trim((string) ($validated['pt_selection'] ?? 'none'));

        $ptPenaltyAmount = 0;
        if ($rawPtSelection === 'reactivate') {
            if (!$member->personalTrainer || !$member->pt_sessions || !$member->is_pt_expired) {
                return redirect()->route('member.payments')
                    ->with('error', 'Reaktivasi jasa PT hanya tersedia untuk PT yang masa aktifnya sudah berakhir.');
            }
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

        $packageAmount = $member->category === 'student' ? $plan->student_price : $plan->general_price;
        $registrationFee = $member->shouldPayRegistrationFee() ? Member::REGISTRATION_FEE : 0;
        $additionalCardAddon = MembershipAddon::additionalNewCard();
        $additionalCardFee = ($request->boolean('additional_new_card') && $additionalCardAddon->is_active)
            ? (int) $additionalCardAddon->price
            : 0;
        $ptAmount = $pt['price'];
        $amount = $packageAmount + $registrationFee + $additionalCardFee + $ptAmount + $ptPenaltyAmount;
        $method = $validated['method'];

        $periodStart = ($member->end_date && $member->end_date->isFuture())
            ? $member->end_date->copy()->startOfDay()
            : today();
        $periodEnd = $periodStart->copy()->addMonths($plan->duration_months);

        Payment::create([
            'reference'           => Payment::generateReference(),
            'member_id'           => $member->id,
            'plan_id'             => $plan->id,
            'personal_trainer_id' => $pt['trainer_id'],
            'pt_sessions'         => $pt['sessions'],
            'pt_bonus_sessions'   => $pt['bonus_sessions'],
            'pt_expiry_days'      => $pt['expiry_days'] ?: null,
            'package_amount'      => $packageAmount,
            'registration_fee'    => $registrationFee,
            'additional_card_fee' => $additionalCardFee,
            'pt_amount'           => $ptAmount,
            'pt_penalty_amount'   => $ptPenaltyAmount,
            'amount'              => $amount,
            'status'              => 'pending',
            'method'              => $method,
            'paid_at'             => null,
            'period_start'        => $periodStart->toDateString(),
            'period_end'          => $periodEnd->toDateString(),
        ]);

        $successMessage = $method === 'cash'
            ? 'Tagihan pembayaran Tunai berhasil dibuat. Silakan bayar langsung di lokasi gym untuk dikonfirmasi admin.'
            : 'Tagihan QRIS berhasil dibuat. Silakan lakukan pembayaran lalu klik "Pembayaran Selesai".';

        return redirect()->route('member.payments')
            ->with('success', $successMessage);
    }

    public function completePayment(Payment $payment)
    {
        $member = Auth::guard('member')->user();

        if ((int) $payment->member_id !== (int) $member->id) {
            abort(403);
        }

        if ($payment->status === 'cancelled') {
            return redirect()->route('member.payments')
                ->with('error', 'Tagihan yang sudah dibatalkan tidak dapat diselesaikan.');
        }

        if (!$payment->member_confirmed_at) {
            $payment->update([
                'member_confirmed_at' => now(),
            ]);
        }

        $payment->loadMissing(['plan', 'personalTrainer']);

        if ($payment->method === 'qris') {
            return redirect()->route('member.payments')
                ->with('qris_fullscreen_success', $this->buildQrisSuccessPayload($payment, $member, $payment->plan));
        }

        return redirect()->route('member.payments')
            ->with('success', 'Konfirmasi pembayaran Tunai telah dicatat. Silakan tunjukkan ke admin di kasir.');
    }

    public function paymentProof(Payment $payment)
    {
        $member = Auth::guard('member')->user();

        if ((int) $payment->member_id !== (int) $member->id) {
            abort(403);
        }

        if (!$payment->proof_path || !Storage::disk('public')->exists($payment->proof_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($payment->proof_path);
    }

    private function buildQrisSuccessPayload(Payment $payment, $member, $plan = null): array
    {
        $planLabel = $plan?->name ?? ($member->plan?->name ?? 'Membership');
        if ($payment->personalTrainer) {
            $sesiLabel = PersonalTrainer::formatSessionLabel($payment->pt_sessions, (int) $payment->pt_bonus_sessions);
            $planLabel .= ' + PT ' . $payment->personalTrainer->name . ($sesiLabel ? " ({$sesiLabel})" : '');
        }

        return [
            'reference' => $payment->reference,
            'member'    => $member->full_name,
            'plan'      => $planLabel,
            'amount'    => 'Rp' . number_format($payment->amount, 0, ',', '.'),
        ];
    }

    public function cancelPayment(Payment $payment)
    {
        $member = Auth::guard('member')->user();

        if ((int) $payment->member_id !== (int) $member->id) {
            abort(403);
        }

        if ($payment->status !== 'pending') {
            return redirect()->route('member.payments')
                ->with('error', 'Hanya tagihan berstatus menunggu yang dapat dibatalkan.');
        }

        $payment->update([
            'status' => 'cancelled',
        ]);

        return redirect()->route('member.payments')
            ->with('success', 'Tagihan pembayaran QRIS berhasil dibatalkan.');
    }

    public function profile()
    {
        $member = Auth::guard('member')->user();
        $member->load('plan');
        $member->updateMembershipStatus();

        $totalCheckIns = $member->checkIns()
            ->where('access_status', 'allowed')
            ->count();

        $monthCheckIns = $member->checkIns()
            ->where('access_status', 'allowed')
            ->whereYear('checked_in_at', now()->year)
            ->whereMonth('checked_in_at', now()->month)
            ->count();

        $recentCheckIns = $member->checkIns()
            ->latest('checked_in_at')
            ->limit(5)
            ->get();

        $completion = $member->profile_completion;
        $bmi = $member->bmi;
        $bmiCategory = $member->bmi_category;

        return view('member.profile', compact(
            'member',
            'totalCheckIns',
            'monthCheckIns',
            'recentCheckIns',
            'completion',
            'bmi',
            'bmiCategory'
        ));
    }

    public function updateProfile(Request $request)
    {
        $member = Auth::guard('member')->user();

        $validated = $request->validate([
            'full_name'     => 'required|string|max:255',
            'phone'         => 'required|string|max:20',
            'birth_date'    => 'nullable|date|before:today',
            'address'       => 'nullable|string|max:1000',
            'gender'        => 'nullable|in:male,female',
            'height_cm'     => 'nullable|numeric|min:80|max:250',
            'weight_kg'     => 'nullable|numeric|min:20|max:300',
            'fitness_level' => 'nullable|in:beginner,intermediate,advanced',
            'fitness_goal'  => 'nullable|string|max:500',
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'phone.required'     => 'Nomor WhatsApp wajib diisi.',
            'birth_date.before'  => 'Tanggal lahir harus sebelum hari ini.',
            'height_cm.min'      => 'Tinggi badan minimal 80 cm.',
            'height_cm.max'      => 'Tinggi badan maksimal 250 cm.',
            'weight_kg.min'      => 'Berat badan minimal 20 kg.',
            'weight_kg.max'      => 'Berat badan maksimal 300 kg.',
        ]);

        $member->update($validated);

        try {
            app(GoogleSheetsService::class)->upsertMember($member->fresh());
        } catch (\Throwable $e) {
            Log::warning('Gagal memperbarui profil member ke Google Sheets: ' . $e->getMessage());
        }

        return redirect()->route('member.profile')
            ->with('success', 'Profil member berhasil diperbarui.');
    }
}