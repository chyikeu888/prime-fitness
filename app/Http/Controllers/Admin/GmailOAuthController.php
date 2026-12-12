<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GmailApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GmailOAuthController extends Controller
{
    public function __construct(
        protected GmailApiService $gmailApiService
    ) {}

    public function redirect(Request $request)
    {
        try {
            $state = Str::random(40);
            $request->session()->put('gmail_oauth_state', $state);

            return redirect()->away($this->gmailApiService->getAuthorizationUrl($state));
        } catch (\Throwable $e) {
            Log::warning('Gagal memulai koneksi OAuth Gmail.', [
                'admin_id' => Auth::guard('admin')->id(),
                'message'  => $e->getMessage(),
            ]);

            return redirect()->route('admin.dashboard')
                ->with('error', 'Gagal memulai koneksi Gmail OAuth: ' . $e->getMessage());
        }
    }

    public function callback(Request $request)
    {
        if ($request->filled('error')) {
            $request->session()->forget('gmail_oauth_state');

            return redirect()->route('admin.dashboard')
                ->with('error', 'Koneksi Gmail dibatalkan atau ditolak oleh pengguna.');
        }

        $expectedState = (string) $request->session()->pull('gmail_oauth_state', '');
        $receivedState = (string) $request->query('state', '');

        if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState)) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Sesi OAuth Gmail tidak valid. Silakan coba hubungkan kembali.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Kode otorisasi OAuth Gmail tidak ditemukan.');
        }

        try {
            $this->gmailApiService->handleCallback($code, Auth::guard('admin')->id());

            return redirect()->route('admin.dashboard')
                ->with('success', 'Akun Gmail pengirim OTP berhasil dihubungkan melalui OAuth 2.0.');
        } catch (\Throwable $e) {
            Log::warning('Gagal menyelesaikan callback OAuth Gmail.', [
                'admin_id' => Auth::guard('admin')->id(),
                'message'  => 'OAuth token exchange failed.',
            ]);

            return redirect()->route('admin.dashboard')
                ->with('error', 'Gagal menghubungkan akun Gmail OAuth. Silakan ulangi proses otorisasi.');
        }
    }

    public function disconnect()
    {
        $this->gmailApiService->disconnect();

        return redirect()->route('admin.dashboard')
            ->with('success', 'Koneksi Gmail OAuth berhasil diputuskan.');
    }
}
