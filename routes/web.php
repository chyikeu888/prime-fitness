<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\Auth\MemberActivationController;
use App\Http\Controllers\Auth\MemberRegisterController;
use App\Http\Controllers\Auth\UnifiedLoginController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\GmailOAuthController;
use App\Http\Controllers\Admin\MemberAnalyticsController;
use App\Http\Controllers\Admin\MemberManageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\ChatController;
use App\Http\Controllers\PrimaController;
use App\Http\Controllers\Admin\MembershipPlanController;
use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\MemberAuthenticate;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleSheetsController;

// ─── Public ──────────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// Prima (chatbot) untuk pengunjung umum (guest) di halaman publik, tanpa middleware login member
Route::prefix('prima-guest')->name('guest.prima.')->middleware('throttle:60,1')->controller(PrimaController::class)->group(function () {
    Route::post('/buka', 'guestBuka')->name('buka');
    Route::post('/chat', 'guestChat')->name('chat');
    Route::post('/menu', 'guestMenu')->name('menu');
    Route::post('/kembali', 'guestKembali')->name('kembali');
    Route::get('/riwayat', 'guestRiwayat')->name('riwayat');
    Route::get('/pesan-baru', 'guestPesanBaru')->name('pesan-baru');
});

// ─── Unified Auth (Satu Halaman Login untuk Admin & Member) ──────────────────
Route::get('/login',  [UnifiedLoginController::class, 'showForm'])->name('login');
Route::post('/login', [UnifiedLoginController::class, 'login']);
Route::match(['get', 'post'], '/logout', [UnifiedLoginController::class, 'logout'])->name('logout');

// Pendaftaran akun hanya untuk Member
Route::get('/register',  [MemberRegisterController::class, 'showForm'])->name('register');
Route::post('/register', [MemberRegisterController::class, 'register']);

// Aktivasi Akun Member Lama (Data dari Google Sheets)
Route::get('/aktivasi',                 [MemberActivationController::class, 'showForm'])->name('member.activate');
Route::post('/aktivasi/kirim-otp',      [MemberActivationController::class, 'sendOtp'])->name('member.activate.send-otp');
Route::post('/aktivasi/kirim-ulang',    [MemberActivationController::class, 'resendOtp'])->name('member.activate.resend-otp');
Route::post('/aktivasi/verifikasi-otp', [MemberActivationController::class, 'verifyOtp'])->name('member.activate.verify-otp');
Route::post('/aktivasi/buat-password',  [MemberActivationController::class, 'setPassword'])->name('member.activate.set-password');
Route::post('/aktivasi/reset',          [MemberActivationController::class, 'reset'])->name('member.activate.reset');

// ─── Member Area (Protected) ─────────────────────────────────────────────────
Route::middleware(MemberAuthenticate::class)->group(function () {
    Route::get('/dashboard', [MemberController::class, 'dashboard'])->name('member.dashboard');

    // Pembayaran Member (Tunai & QRIS)
    Route::get('/pembayaran', [MemberController::class, 'payments'])->name('member.payments');
    Route::post('/pembayaran', [MemberController::class, 'storePayment'])->name('member.payments.store');
    Route::post('/pembayaran/{payment}/selesai', [MemberController::class, 'completePayment'])->name('member.payments.complete');
    Route::get('/pembayaran/{payment}/bukti', [MemberController::class, 'paymentProof'])->name('member.payments.proof');
    Route::post('/pembayaran/{payment}/cancel', [MemberController::class, 'cancelPayment'])->name('member.payments.cancel');

    // Profile Member
    Route::get('/profile', [MemberController::class, 'profile'])->name('member.profile');
    Route::put('/profile', [MemberController::class, 'updateProfile'])->name('member.profile.update');

    // Prima (chatbot) di dashboard member: fetch JSON, diteruskan ke ai-service
    Route::prefix('prima')->name('member.prima.')->controller(PrimaController::class)->group(function () {
        Route::post('/buka', 'buka')->name('buka');
        Route::post('/chat', 'chat')->name('chat');
        Route::post('/menu', 'menu')->name('menu');
        Route::post('/kembali', 'kembali')->name('kembali');
        Route::get('/riwayat', 'riwayat')->name('riwayat');
        Route::get('/pesan-baru', 'pesanBaru')->name('pesan-baru');
    });
});

// ─── Admin Area (Protected) ──────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    Route::match(['get', 'post'], '/logout', [UnifiedLoginController::class, 'logout'])->name('logout');

    Route::middleware(AdminAuthenticate::class)->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Members (terintegrasi dengan Google Sheets)
        Route::get('/members',                   [MemberManageController::class, 'index'])->name('members.index');
        Route::post('/members/sync',             [MemberManageController::class, 'syncSheets'])->name('members.sync');
        Route::get('/members/create',            [MemberManageController::class, 'create'])->name('members.create');
        Route::post('/members',                  [MemberManageController::class, 'store'])->name('members.store');
        Route::get('/members/{member}',          [MemberManageController::class, 'show'])->name('members.show');
        Route::get('/members/{member}/edit',     [MemberManageController::class, 'edit'])->name('members.edit');
        Route::put('/members/{member}',          [MemberManageController::class, 'update'])->name('members.update');
        Route::delete('/members/{member}',           [MemberManageController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{member}/checkin',     [MemberManageController::class, 'checkin'])->name('members.checkin');
        Route::post('/members/{member}/pt-session',  [MemberManageController::class, 'completePtSession'])->name('members.pt-session.complete');
        Route::delete('/members/{member}/pt-session',[MemberManageController::class, 'undoPtSession'])->name('members.pt-session.undo');

        // Payments
        Route::get('/payments',                     [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create',              [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments',                    [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}/bukti',     [PaymentController::class, 'proof'])->name('payments.proof');
        Route::post('/payments/{payment}/bukti',    [PaymentController::class, 'uploadProof'])->name('payments.proof.upload');
        Route::patch('/payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
        Route::patch('/payments/{payment}/cancel',  [PaymentController::class, 'cancel'])->name('payments.cancel');
        Route::delete('/payments/{payment}',        [PaymentController::class, 'destroy'])->name('payments.destroy');

        // Check-ins
        Route::get('/check-ins',  [CheckInController::class, 'index'])->name('checkins.index');
        Route::post('/check-ins', [CheckInController::class, 'store'])->name('checkins.store');

        // Chat (Prima): halaman dan aksi kecil lewat fetch JSON, diteruskan ke ai-service
        Route::prefix('chat')->name('chat.')->controller(ChatController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/percakapan', 'percakapan')->name('percakapan');
            Route::get('/riwayat', 'riwayat')->name('riwayat');
            Route::post('/percakapan/{tiket}/balas', 'balas')->whereNumber('tiket')->name('balas');
            Route::post('/percakapan/{tiket}/selesai', 'selesai')->whereNumber('tiket')->name('selesai');
            Route::get('/saran/{tiket}', 'saran')->whereNumber('tiket')->name('saran');
            Route::get('/template', 'template')->name('template');
            Route::post('/template', 'simpanTemplate')->name('template.store');
            Route::put('/template/{id}', 'ubahTemplate')->whereNumber('id')->name('template.update');
            Route::delete('/template/{id}', 'hapusTemplate')->whereNumber('id')->name('template.destroy');
            Route::get('/orang', 'orang')->name('orang');
            Route::get('/peluang', 'peluang')->name('peluang');
            Route::post('/peluang/kirim', 'kirimPeluang')->name('peluang.kirim');
            Route::post('/peluang/lewati', 'lewatiPeluang')->name('peluang.lewati');
            Route::get('/ringkasan', 'ringkasan')->name('ringkasan');
            Route::post('/ajari', 'ajari')->name('ajari');
            Route::post('/abaikan', 'abaikan')->name('abaikan');
            Route::get('/riwayat-chat', 'riwayatChat')->name('riwayat-chat');
            Route::post('/kirim', 'kirim')->name('kirim');
        });

        // Plans (Membership & Personal Trainer)
        Route::get('/plans',                    [MembershipPlanController::class, 'index'])->name('plans.index');
        Route::post('/plans',                   [MembershipPlanController::class, 'store'])->name('plans.store');
        Route::put('/plans/additional-new-card',[MembershipPlanController::class, 'updateAdditionalNewCard'])->name('plans.additional-card.update');
        Route::put('/plans/{plan}',             [MembershipPlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{plan}',          [MembershipPlanController::class, 'destroy'])->name('plans.destroy');
        Route::post('/plans/trainers',          [MembershipPlanController::class, 'storeTrainer'])->name('plans.trainers.store');
        Route::put('/plans/trainers/{trainer}', [MembershipPlanController::class, 'updateTrainer'])->name('plans.trainers.update');
        Route::delete('/plans/trainers/{trainer}', [MembershipPlanController::class, 'destroyTrainer'])->name('plans.trainers.destroy');

        // Member Analytics
        Route::get('/analytics', [MemberAnalyticsController::class, 'index'])->name('analytics.index');
        Route::post('/analytics/send-reminder', [MemberAnalyticsController::class, 'sendReminder'])->name('analytics.send-reminder');

        // Gmail API OAuth Disconnect
        Route::post('/google/oauth/disconnect', [GmailOAuthController::class, 'disconnect'])->name('google.oauth.disconnect');
    });

    Route::get('/test-google-sheets', [
        GoogleSheetsController::class,
        'test',
    ]);
});

// ─── Gmail API OAuth 2.0 (Hanya Admin) ───────────────────────────────────────
Route::middleware(AdminAuthenticate::class)->group(function () {
    Route::get('/google/oauth/connect', [GmailOAuthController::class, 'redirect'])->name('admin.google.oauth.connect');
    Route::get('/google/oauth/callback', [GmailOAuthController::class, 'callback'])->name('admin.google.oauth.callback');
});