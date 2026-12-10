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
        $query = CheckIn::with('member')->orderByDesc('checked_in_at');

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
            'member_code' => 'required|string|exists:members,member_code',
        ], [
            'member_code.exists' => 'Kode member tidak ditemukan.',
        ]);

        $member = Member::where('member_code', $request->member_code)->firstOrFail();
        $status = in_array($member->status, ['active', 'expiring']) ? 'allowed' : 'blocked';

        CheckIn::create([
            'member_id'     => $member->id,
            'checked_in_at' => now(),
            'access_status' => $status,
        ]);

        return back()->with(
            $status === 'allowed' ? 'success' : 'error',
            $status === 'allowed'
                ? "✓ {$member->full_name} ({$member->member_code}) diizinkan masuk."
                : "✗ {$member->full_name} — masa aktif sudah habis."
        );
    }
}
