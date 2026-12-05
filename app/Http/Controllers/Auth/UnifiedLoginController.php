<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UnifiedLoginController extends Controller
{
    public function showForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        // 1. Cek akun di tabel admins (Role: Admin)
        $admin = Admin::where('email', $credentials['email'])->first();
        if ($admin && $admin->password && Hash::check($credentials['password'], $admin->password)) {
            if (Hash::needsRehash($admin->password)) {
                $admin->forceFill([
                    'password' => Hash::make($credentials['password']),
                ])->save();
            }

            if (Auth::guard('member')->check()) {
                Auth::guard('member')->logout();
            }

            Auth::guard('admin')->login($admin, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        // 2. Cek akun di tabel members (Role: Member)
        $member = Member::where('email', $credentials['email'])->first();
        if ($member && $member->password && Hash::check($credentials['password'], $member->password)) {
            if (Hash::needsRehash($member->password)) {
                $member->forceFill([
                    'password' => Hash::make($credentials['password']),
                ])->save();
            }

            if (Auth::guard('admin')->check()) {
                Auth::guard('admin')->logout();
            }

            Auth::guard('member')->login($member, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('member.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi salah.',
        ])->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        $wasAdmin = Auth::guard('admin')->check();

        if ($wasAdmin) {
            Auth::guard('admin')->logout();
        }

        if (Auth::guard('member')->check()) {
            Auth::guard('member')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($wasAdmin ? 'login' : 'home');
    }
}
