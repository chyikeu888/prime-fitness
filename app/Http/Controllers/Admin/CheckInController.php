<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Member;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function index(Request $request)
    {
        $query = CheckIn::with('member')->whereHas('member')->orderByDesc('checked_in_at');

        if ($search = $request->input('search')) {
            $query->whereHas('member', fn($q) =>
                $q->where('full_name', 'like', "%$search%")
                  ->orWhere('member_code', 'like', "%$search%")
            );
        }

        if ($status = $request->input('status')) {
            $query->where('access_status', $status);
        }

        $checkIns = $query->paginate(30)->withQueryString();
        return view('admin.checkins.index', compact('checkIns'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'member_code' => 'required|string|max:255',
        ], [
            'member_code.required' => 'Kode member atau QR Code wajib diisi.',
        ]);

        $input = trim((string) $request->input('member_code'));
        $isQrScan = false;

        if (str_starts_with($input, 'PFM1.')) {
            $member = Member::verifyQrPayload($input);
            if (!$member) {
                return back()
                    ->withInput()
                    ->withErrors(['member_code' => 'QR Code tidak valid atau telah dipalsukan.'])
                    ->with('error', '✗ QR Code tidak valid atau telah dipalsukan.');
            }
            $isQrScan = true;
        } else {
            $member = Member::verifyQrPayload($input);
            if ($member) {
                $isQrScan = true;
            } else {
                $member = Member::where('member_code', $input)->first();
            }

            if (!$member) {
                return back()
                    ->withInput()
                    ->withErrors(['member_code' => 'Kode member atau QR Code tidak ditemukan.']);
            }
        }

        $access = $member->evaluateCheckInAccess();

        if (!$access['allowed']) {
            return back()->with('checkin_denied', [
                'reason_title' => $access['reason_title'],
                'reason_lines' => $access['reason_lines'],
                'member_name'  => $member->full_name,
                'member_code'  => $member->member_code,
            ]);
        }

        CheckIn::create([
            'member_id'     => $member->id,
            'checked_in_at' => now(),
            'access_status' => 'allowed',
            'notes'         => $isQrScan ? 'QR Scan' : null,
        ]);

        $member->load('personalTrainer');
        $ptNotice = '';
        if ($request->boolean('complete_pt_session') && $member->personalTrainer && $member->pt_remaining_sessions > 0) {
            $log = $member->recordPtSessionCompleted($isQrScan ? 'QR Scan' : 'Check-in');
            if ($log) {
                $member->refresh()->load('personalTrainer');
                $ptNotice = " | PT {$member->personalTrainer->short_name} pertemuan ke-{$log->session_number}: {$member->pt_session_status_text}";
            }
        } elseif ($member->personalTrainer && $member->pt_total_sessions > 0) {
            $ptNotice = " | PT {$member->personalTrainer->short_name}: {$member->pt_session_status_text}";
        }

        return back()->with(
            'success',
            "✓ {$member->full_name} ({$member->member_code}) diizinkan masuk.{$ptNotice}"
        );
    }
}
