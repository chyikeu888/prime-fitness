<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class MemberRegisterController extends Controller
{
    public function showForm(Request $request)
    {
        // Jika sudah login, redirect sesuai guard
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        if (Auth::guard('member')->check()) {
            return redirect()->route('member.dashboard');
        }

        $plans = MembershipPlan::active()->orderBy('duration_months')->get();
        $selectedPlanId = $request->query('plan');
        $selectedPlan = $selectedPlanId
            ? $plans->find($selectedPlanId)
            : $plans->firstWhere('duration_months', 3) ?? $plans->first();

        return view('auth.register', compact('plans', 'selectedPlan'));
    }

    public function register(Request $request)
    {
        // Pastikan akun admin tidak dapat didaftarkan melalui form publik
        if (Admin::where('email', $request->email)->exists()) {
            return back()->withErrors([
                'email' => 'Email ini terdaftar sebagai akun admin dan tidak dapat digunakan untuk mendaftar member.',
            ])->withInput();
        }

        $request->validate([
            'full_name'    => 'required|string|max:255',
            'birth_date'   => 'required|date|before:today',
            'address'      => 'required|string|max:1000',
            'email'        => 'required|email|unique:members,email|unique:admins,email',
            'phone'        => 'required|string|max:20',
            'password'     => ['required', 'confirmed', Password::min(8)],
            'plan_id'      => 'required|exists:membership_plans,id',
            'consent'      => 'accepted',
        ], [
            'full_name.required'  => 'Nama lengkap wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before'   => 'Tanggal lahir harus sebelum hari ini.',
            'address.required'    => 'Alamat wajib diisi.',
            'email.required'      => 'Email wajib diisi.',
            'email.unique'        => 'Email sudah terdaftar.',
            'phone.required'      => 'Nomor WhatsApp wajib diisi.',
            'password.required'   => 'Kata sandi wajib diisi.',
            'password.confirmed'  => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'        => 'Kata sandi minimal 8 karakter.',
            'plan_id.required'    => 'Pilih paket membership.',
            'consent.accepted'    => 'Anda harus menyetujui penggunaan data.',
        ]);

        // Selalu buat sebagai Member saja (Admin tidak bisa daftar)
        $member = Member::createWithSequentialCode([
            'full_name'                 => $request->full_name,
            'birth_date'                => $request->birth_date,
            'address'                   => $request->address,
            'email'                     => $request->email,
            'phone'                     => $request->phone,
            'password'                  => Hash::make($request->password),
            'plan_id'                   => $request->plan_id,
            'category'                  => in_array($request->category, ['student', 'general']) ? $request->category : 'general',
            'status'                    => 'pending',
            'payment_status'            => 'unpaid',
            'requires_registration_fee' => true,
        ]);

        try {
            app(GoogleSheetsService::class)->upsertMember($member);
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkronisasi member baru ke Google Sheets: ' . $e->getMessage());
        }

        Auth::guard('member')->login($member);

        return redirect()->route('member.dashboard')
            ->with('success', 'Pendaftaran berhasil! Akun Anda sedang menunggu konfirmasi admin.');
    }
}
