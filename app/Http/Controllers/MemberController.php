<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function dashboard()
    {
        $member = Auth::guard('member')->user();
        $member->load('plan');
        $member->updateMembershipStatus();

        return view('member.dashboard', compact('member'));
    }

    public function profile()
    {
        $member = Auth::guard('member')->user();
        $member->load('plan');
        $member->updateMembershipStatus();

        $totalCheckIns = $member->checkIns()->where('access_status', 'allowed')->count();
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

        return redirect()->route('member.profile')
            ->with('success', 'Profil member berhasil diperbarui.');
    }
}
