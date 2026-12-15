<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\PersonalTrainer;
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

        $query = Member::with(['plan', 'personalTrainer']);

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
        $plans    = MembershipPlan::active()->orderBy('duration_months')->get();
        $trainers = PersonalTrainer::active()->get();
        return view('admin.members.create', compact('plans', 'trainers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'      => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'email'          => 'nullable|email|unique:members,email',
            'category'       => 'required|in:student,general',
            'plan_id'          => 'required|exists:membership_plans,id',
            'pt_selection'     => 'nullable|string',
            'pt_sessions_used' => 'nullable|integer|min:0',
            'pt_started_at'    => 'nullable|date',
            'pt_expires_at'    => 'nullable|date',
            'start_date'       => 'required|date',
            'payment_status' => 'required|in:paid,unpaid',
            'notes'          => 'nullable|string',
            'birth_date'     => 'nullable|date',
            'address'        => 'nullable|string',
        ]);

        $pt = PersonalTrainer::parseSelection($data['pt_selection'] ?? 'none');
        unset($data['pt_selection']);

        $plan = MembershipPlan::findOrFail($data['plan_id']);
        $start = Carbon::parse($data['start_date']);
        $end = $start->copy()->addMonths($plan->duration_months);

        $days = now()->diffInDays($end, false);
        if ($days <= 0) $status = 'expired';
        elseif ($days <= 7) $status = 'expiring';
        else $status = 'active';

        $temporaryPassword = Str::password(10, symbols: false);

        $member = Member::createWithSequentialCode(array_merge($data, [
            'personal_trainer_id' => $pt['trainer_id'],
            'pt_sessions'         => $pt['sessions'],
            'pt_bonus_sessions'   => $pt['bonus_sessions'],
            'pt_started_at'       => $pt['trainer_id'] ? $start->toDateString() : null,
            'pt_expires_at'       => $pt['trainer_id'] ? $start->copy()->addDays($pt['expiry_days'])->toDateString() : null,
            'password'            => Hash::make($temporaryPassword),
            'end_date'            => $end->toDateString(),
            'status'              => $status,
        ]));

        // Auto-create payment if paid
        if ($data['payment_status'] === 'paid') {
            $price = $data['category'] === 'student' ? $plan->student_price : $plan->general_price;
            $ptAmount = $pt['price'];
            Payment::create([
                'reference'           => Payment::generateReference(),
                'member_id'           => $member->id,
                'plan_id'             => $plan->id,
                'personal_trainer_id' => $pt['trainer_id'],
                'pt_sessions'         => $pt['sessions'],
                'pt_bonus_sessions'   => $pt['bonus_sessions'],
                'pt_expiry_days'      => $pt['expiry_days'] ?: null,
                'package_amount'      => $price,
                'registration_fee'    => 0,
                'pt_amount'           => $ptAmount,
                'pt_penalty_amount'   => 0,
                'amount'              => $price + $ptAmount,
                'status'              => 'paid',
                'method'              => 'cash',
                'paid_at'             => today(),
                'period_start'        => $data['start_date'],
                'period_end'          => $end->toDateString(),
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
        $member->load([
            'plan',
            'personalTrainer',
            'payments.personalTrainer',
            'checkIns' => fn ($q) => $q->orderByDesc('checked_in_at')->limit(10),
            'ptSessionLogs' => fn ($q) => $q->with('personalTrainer')->limit(30),
        ]);
        return view('admin.members.show', compact('member'));
    }

    public function edit(Member $member)
    {
        $plans    = MembershipPlan::active()->orderBy('duration_months')->get();
        $trainers = PersonalTrainer::active()->get();
        return view('admin.members.edit', compact('member', 'plans', 'trainers'));
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'full_name'      => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'email'          => 'nullable|email|unique:members,email,' . $member->id,
            'category'       => 'required|in:student,general',
            'plan_id'          => 'required|exists:membership_plans,id',
            'pt_selection'     => 'nullable|string',
            'pt_sessions_used' => 'nullable|integer|min:0',
            'pt_started_at'    => 'nullable|date',
            'pt_expires_at'    => 'nullable|date',
            'start_date'       => 'required|date',
            'end_date'       => 'required|date|after_or_equal:start_date',
            'status'         => 'required|in:active,expiring,expired,pending',
            'payment_status' => 'required|in:paid,unpaid',
            'notes'          => 'nullable|string',
            'birth_date'     => 'nullable|date',
            'address'        => 'nullable|string',
        ]);

        if (array_key_exists('pt_selection', $data)) {
            $pt = PersonalTrainer::parseSelection($data['pt_selection'] ?? 'none');
            $ptChanged = ((int) $member->personal_trainer_id !== (int) $pt['trainer_id'])
                || ((int) $member->pt_sessions !== (int) $pt['sessions']);

            $data['personal_trainer_id'] = $pt['trainer_id'];
            $data['pt_sessions'] = $pt['sessions'];
            $data['pt_bonus_sessions'] = $pt['bonus_sessions'];
            unset($data['pt_selection']);

            if ($pt['trainer_id'] === null) {
                $data['pt_sessions_used'] = 0;
                $data['pt_started_at'] = null;
                $data['pt_expires_at'] = null;
            } else {
                if (array_key_exists('pt_sessions_used', $data) && $data['pt_sessions_used'] !== null) {
                    $maxTotal = (int) $pt['sessions'] + (int) $pt['bonus_sessions'];
                    $data['pt_sessions_used'] = min($maxTotal, max(0, (int) $data['pt_sessions_used']));
                } elseif ($ptChanged) {
                    $data['pt_sessions_used'] = 0;
                }

                $submittedPtStart = $data['pt_started_at'] ?? null;
                $submittedPtEnd = $data['pt_expires_at'] ?? null;

                if ($ptChanged && empty($submittedPtEnd)) {
                    $ptStartDate = $submittedPtStart ? Carbon::parse($submittedPtStart) : today();
                    $data['pt_started_at'] = $ptStartDate->toDateString();
                    $data['pt_expires_at'] = $ptStartDate->copy()->addDays($pt['expiry_days'])->toDateString();
                } else {
                    if ($submittedPtStart) {
                        $data['pt_started_at'] = $submittedPtStart;
                    } elseif (!$member->pt_started_at) {
                        $data['pt_started_at'] = today()->toDateString();
                    }

                    if ($submittedPtEnd) {
                        $data['pt_expires_at'] = $submittedPtEnd;
                    } elseif (!$member->pt_expires_at) {
                        $baseStart = Carbon::parse($data['pt_started_at']);
                        $data['pt_expires_at'] = $baseStart->copy()->addDays($pt['expiry_days'])->toDateString();
                    }
                }
            }
        } elseif (array_key_exists('pt_sessions_used', $data) && $data['pt_sessions_used'] !== null) {
            $maxTotal = $member->pt_total_sessions;
            $data['pt_sessions_used'] = min($maxTotal, max(0, (int) $data['pt_sessions_used']));
        } else {
            unset($data['pt_sessions_used']);
        }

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

        $message = 'Check-in berhasil dicatat.';
        if ($request->boolean('complete_pt_session')) {
            $member->load('personalTrainer');
            if ($log = $member->recordPtSessionCompleted('Check-in manual')) {
                $member->refresh()->load('personalTrainer');
                $message .= ' Pertemuan PT ke-' . $log->session_number . ' selesai (' . $member->pt_session_status_text . ').';
            }
        }

        return back()->with('success', $message);
    }

    public function completePtSession(Request $request, Member $member)
    {
        $request->validate([
            'notes' => 'nullable|string|max:255',
        ]);

        $member->load('personalTrainer');
        if (!$member->personalTrainer || $member->pt_total_sessions <= 0) {
            return back()->with('error', 'Member belum memiliki paket Personal Trainer aktif.');
        }

        if ($member->pt_remaining_sessions <= 0) {
            return back()->with('error', 'Pertemuan sesi berakhir. Semua sesi PT sudah selesai digunakan.');
        }

        $log = $member->recordPtSessionCompleted($request->input('notes'));
        if (!$log) {
            return back()->with('error', 'Gagal mencatat pertemuan PT.');
        }

        $member->refresh()->load('personalTrainer');
        $statusText = $member->is_pt_ended
            ? 'Pertemuan sesi berakhir'
            : "Sisa {$member->pt_remaining_sessions}x sesi ({$member->pt_sessions_completed}/{$member->pt_total_sessions} selesai)";

        return back()->with(
            'success',
            "Pertemuan PT ke-{$log->session_number} bersama {$member->personalTrainer->name} selesai dicatat. {$statusText}."
        );
    }

    public function undoPtSession(Member $member)
    {
        if (!$member->undoLastPtSession()) {
            return back()->with('error', 'Belum ada pertemuan PT selesai yang bisa dibatalkan.');
        }

        $member->refresh()->load('personalTrainer');

        return back()->with(
            'success',
            '1 catatan pertemuan PT terakhir dibatalkan. ' . $member->pt_session_status_text . '.'
        );
    }
}
