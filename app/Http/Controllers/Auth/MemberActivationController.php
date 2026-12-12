<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Member;
use App\Models\MemberActivationOtp;
use App\Services\GmailApiService;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class MemberActivationController extends Controller
{
    public const OTP_EXPIRY_MINUTES = 5;
    public const MAX_OTP_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_RESENDS = 3;

    public function __construct(
        protected GmailApiService $gmailApiService
    ) {}

    public function showForm(Request $request)
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        if (Auth::guard('member')->check()) {
            return redirect()->route('member.dashboard');
        }

        $step = 1;
        $activationEmail = session('activation_email');
        $memberCode = session('activation_member_code');
        $cooldownRemaining = 0;

        if (session('activation_verified_otp_id') && session('activation_member_id')) {
            $step = 3;
        } elseif (session('activation_otp_id') && session('activation_member_id')) {
            $otpRecord = MemberActivationOtp::find(session('activation_otp_id'));
            if ($otpRecord && $otpRecord->verified_at === null) {
                $step = 2;
                if ($otpRecord->last_sent_at) {
                    $elapsed = $otpRecord->last_sent_at->diffInSeconds(now(), false);
                    $cooldownRemaining = max(0, self::RESEND_COOLDOWN_SECONDS - (int) $elapsed);
                }
            } else {
                $this->clearActivationSession($request);
            }
        }

        return view('auth.activate', compact('step', 'activationEmail', 'memberCode', 'cooldownRemaining'));
    }

    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'member_code' => ['required', 'string', 'max:50'],
            'phone'       => ['required', 'string', 'max:30'],
            'email'       => ['required', 'string', 'email', 'max:255', 'regex:/^[^@\s]+@gmail\.com$/i'],
        ], [
            'member_code.required' => 'Nomor member wajib diisi.',
            'phone.required'       => 'Nomor HP terdaftar wajib diisi.',
            'email.required'       => 'Gmail pribadi wajib diisi.',
            'email.email'          => 'Format Gmail tidak valid.',
            'email.regex'          => 'Gunakan alamat Gmail pribadi (@gmail.com).',
        ]);

        $memberCode = trim($validated['member_code']);
        $inputPhone = $this->normalizePhone($validated['phone']);
        $email = strtolower(trim($validated['email']));

        $member = $this->findMemberForActivation($memberCode);
        $dbPhone = $member ? $this->normalizePhone((string) $member->phone) : '';

        if (!$member || $dbPhone === '' || $inputPhone === '' || !hash_equals($dbPhone, $inputPhone)) {
            $this->syncSheetsSafely();
            $member = $this->findMemberForActivation($memberCode);
            $dbPhone = $member ? $this->normalizePhone((string) $member->phone) : '';
        }

        if (!$member || $dbPhone === '' || $inputPhone === '' || !hash_equals($dbPhone, $inputPhone)) {
            return back()
                ->withInput($request->only('member_code', 'phone', 'email'))
                ->withErrors(['member_code' => 'Nomor member atau nomor HP tidak cocok dengan data member yang terdaftar.']);
        }

        if (filled($member->email)) {
            return back()
                ->withInput($request->only('member_code', 'phone', 'email'))
                ->withErrors(['member_code' => 'Akun member ini sudah memiliki email terdaftar. Silakan langsung masuk melalui halaman Login.']);
        }

        if ($this->emailAlreadyUsed($email)) {
            return back()
                ->withInput($request->only('member_code', 'phone', 'email'))
                ->withErrors(['email' => 'Gmail ini sudah digunakan oleh akun lain. Gunakan alamat Gmail yang berbeda.']);
        }

        $rateKey = 'activate-send:' . $member->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()
                ->withInput($request->only('member_code', 'phone', 'email'))
                ->withErrors(['member_code' => "Terlalu banyak permintaan aktivasi. Coba lagi dalam {$seconds} detik."]);
        }
        RateLimiter::hit($rateKey, 900);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otpRecord = DB::transaction(function () use ($member, $email, $otp) {
            MemberActivationOtp::where('member_id', $member->id)
                ->whereNull('verified_at')
                ->delete();

            return MemberActivationOtp::create([
                'member_id'    => $member->id,
                'email'        => $email,
                'otp_hash'     => Hash::make($otp),
                'expires_at'   => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'attempts'     => 0,
                'resend_count' => 0,
                'last_sent_at' => now(),
            ]);
        });

        try {
            $this->gmailApiService->sendOtpEmail($member, $email, $otp, self::OTP_EXPIRY_MINUTES);
        } catch (\Throwable $e) {
            $otpRecord->delete();
            Log::warning('Gagal mengirim OTP aktivasi akun melalui Gmail API.', [
                'member_id' => $member->id,
            ]);

            return back()
                ->withInput($request->only('member_code', 'phone', 'email'))
                ->with('error', 'Gagal mengirim kode OTP melalui Gmail API. Pastikan akun Gmail pengirim sudah terhubung di dashboard admin.');
        }

        $request->session()->put([
            'activation_member_id'   => $member->id,
            'activation_member_code' => $member->member_code,
            'activation_email'       => $email,
            'activation_otp_id'      => $otpRecord->id,
        ]);
        $request->session()->forget('activation_verified_otp_id');

        return redirect()->route('member.activate')
            ->with('success', "Kode OTP telah dikirim ke {$email} (berlaku " . self::OTP_EXPIRY_MINUTES . ' menit).');
    }

    public function resendOtp(Request $request)
    {
        $memberId = $request->session()->get('activation_member_id');
        $otpId = $request->session()->get('activation_otp_id');
        $email = $request->session()->get('activation_email');

        if (!$memberId || !$otpId || !$email) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')
                ->with('error', 'Sesi aktivasi telah berakhir. Silakan ulangi verifikasi data.');
        }

        $otpRecord = MemberActivationOtp::where('id', $otpId)
            ->where('member_id', $memberId)
            ->whereNull('verified_at')
            ->first();

        $member = Member::find($memberId);
        if (!$otpRecord || !$member) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')
                ->with('error', 'Sesi OTP tidak ditemukan. Silakan ulangi dari awal.');
        }

        if ($otpRecord->resend_count >= self::MAX_RESENDS) {
            return back()->with('error', 'Batas pengiriman ulang OTP telah tercapai. Silakan mulai ulang proses aktivasi.');
        }

        if ($otpRecord->last_sent_at) {
            $elapsed = $otpRecord->last_sent_at->diffInSeconds(now(), false);
            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $wait = self::RESEND_COOLDOWN_SECONDS - (int) $elapsed;
                return back()->with('error', "Tunggu {$wait} detik sebelum mengirim ulang kode OTP.");
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otpRecord->update([
            'otp_hash'     => Hash::make($otp),
            'expires_at'   => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'attempts'     => 0,
            'resend_count' => $otpRecord->resend_count + 1,
            'last_sent_at' => now(),
        ]);

        try {
            $this->gmailApiService->sendOtpEmail($member, $email, $otp, self::OTP_EXPIRY_MINUTES);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim ulang OTP aktivasi akun melalui Gmail API.', [
                'member_id' => $member->id,
            ]);

            return back()->with('error', 'Gagal mengirim ulang kode OTP melalui Gmail API.');
        }

        return redirect()->route('member.activate')
            ->with('success', "Kode OTP baru telah dikirim ulang ke {$email}.");
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits'   => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $memberId = $request->session()->get('activation_member_id');
        $otpId = $request->session()->get('activation_otp_id');

        if (!$memberId || !$otpId) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')
                ->with('error', 'Sesi aktivasi tidak valid. Silakan mulai dari langkah pertama.');
        }

        $otpRecord = MemberActivationOtp::where('id', $otpId)
            ->where('member_id', $memberId)
            ->whereNull('verified_at')
            ->first();

        if (!$otpRecord) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')
                ->with('error', 'Kode OTP sudah tidak berlaku. Silakan kirim ulang OTP.');
        }

        if (now()->greaterThan($otpRecord->expires_at)) {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa (berlaku 5 menit). Silakan kirim ulang OTP.']);
        }

        if ($otpRecord->attempts >= self::MAX_OTP_ATTEMPTS) {
            return back()->withErrors(['otp' => 'Batas percobaan OTP habis (maksimal 5 kali). Silakan kirim ulang kode OTP baru.']);
        }

        if (!Hash::check($request->input('otp'), $otpRecord->otp_hash)) {
            $otpRecord->increment('attempts');
            $remaining = max(0, self::MAX_OTP_ATTEMPTS - $otpRecord->attempts);

            return back()->withErrors([
                'otp' => $remaining > 0
                    ? "Kode OTP salah. Sisa percobaan: {$remaining} kali."
                    : 'Batas percobaan OTP habis. Silakan kirim ulang kode OTP baru.',
            ]);
        }

        $otpRecord->update([
            'verified_at' => now(),
        ]);

        $request->session()->put('activation_verified_otp_id', $otpRecord->id);

        return redirect()->route('member.activate')
            ->with('success', 'OTP terverifikasi! Silakan buat kata sandi baru untuk akun Anda.');
    }

    public function setPassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
        ]);

        $memberId = $request->session()->get('activation_member_id');
        $email = $request->session()->get('activation_email');
        $verifiedOtpId = $request->session()->get('activation_verified_otp_id');

        if (!$memberId || !$email || !$verifiedOtpId) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')
                ->with('error', 'Verifikasi OTP diperlukan sebelum membuat kata sandi.');
        }

        $otpRecord = MemberActivationOtp::where('id', $verifiedOtpId)
            ->where('member_id', $memberId)
            ->where('email', $email)
            ->whereNotNull('verified_at')
            ->first();

        if (!$otpRecord || $otpRecord->verified_at->lt(now()->subMinutes(15))) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')
                ->with('error', 'Sesi verifikasi OTP sudah kedaluwarsa. Silakan ulangi proses aktivasi.');
        }

        $errorMessage = null;

        DB::transaction(function () use ($memberId, $email, $request, &$errorMessage) {
            $member = Member::find($memberId);
            if (!$member || filled($member->email)) {
                $errorMessage = 'Akun member tidak dapat diaktivasi karena sudah memiliki email.';
                return;
            }

            if ($this->emailAlreadyUsed($email, $member->id)) {
                $errorMessage = 'Gmail ini sudah digunakan oleh akun lain.';
                return;
            }

            // Hanya menyimpan email dan password pada data member lama
            $member->update([
                'email'    => $email,
                'password' => Hash::make($request->input('password')),
            ]);

            MemberActivationOtp::where('member_id', $member->id)->delete();
        });

        if ($errorMessage !== null) {
            $this->clearActivationSession($request);
            return redirect()->route('member.activate')->with('error', $errorMessage);
        }

        $this->clearActivationSession($request);
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withInput(['email' => $email])
            ->with('success', 'Aktivasi akun berhasil! Silakan masuk menggunakan Gmail dan kata sandi baru Anda.');
    }

    public function reset(Request $request)
    {
        $this->clearActivationSession($request);
        return redirect()->route('member.activate');
    }

    protected function clearActivationSession(Request $request): void
    {
        $request->session()->forget([
            'activation_member_id',
            'activation_member_code',
            'activation_email',
            'activation_otp_id',
            'activation_verified_otp_id',
        ]);
    }

    protected function emailAlreadyUsed(string $email, ?int $ignoreMemberId = null): bool
    {
        $memberQuery = Member::withoutGlobalScope('not_archived')
            ->whereRaw('LOWER(email) = ?', [$email]);

        if ($ignoreMemberId !== null) {
            $memberQuery->where('id', '!=', $ignoreMemberId);
        }

        return $memberQuery->exists()
            || Admin::whereRaw('LOWER(email) = ?', [$email])->exists();
    }

    protected function findMemberForActivation(string $memberCode): ?Member
    {
        $member = Member::where('member_code', $memberCode)->first();
        if ($member) {
            return $member;
        }

        if (ctype_digit($memberCode)) {
            $stripped = ltrim($memberCode, '0');
            if ($stripped !== '') {
                return Member::where('member_code', $stripped)->first()
                    ?? Member::where('member_code', 'like', '%' . $stripped)
                        ->get()
                        ->first(fn (Member $m) => ctype_digit((string) $m->member_code) && ltrim((string) $m->member_code, '0') === $stripped);
            }
        }

        return null;
    }

    protected function syncSheetsSafely(): void
    {
        try {
            app(GoogleSheetsService::class)->syncFromSheets();
        } catch (\Throwable $e) {
            Log::warning('Sinkronisasi Google Sheets saat aktivasi member gagal.', [
                'reason' => 'sheets_unavailable',
            ]);
        }
    }

    protected function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/\.0+$/', '', trim($phone)) ?? trim($phone);
        $digits = preg_replace('/[^0-9]/', '', $cleaned) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '620')) {
            $digits = '0' . substr($digits, 3);
        } elseif (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (!str_starts_with($digits, '0') && strlen($digits) >= 8) {
            $digits = '0' . $digits;
        }

        return $digits;
    }
}
