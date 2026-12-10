<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\Auth\MemberLoginController;
use App\Http\Controllers\Auth\MemberRegisterController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\MemberManageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\MembershipPlanController;
use App\Http\Controllers\Admin\RenewalReminderController;
use App\Http\Controllers\Admin\GoogleSheetsController;
use App\Http\Controllers\GoogleSheetsWebhookController;
use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\MemberAuthenticate;
use Illuminate\Support\Facades\Route;

// ─── Public ──────────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/webhooks/google-sheets', [GoogleSheetsWebhookController::class, 'handle'])->name('webhooks.google-sheets');

// ─── Member Auth (Terpisah sesuai Figma) ──────────────────────────────────────
Route::get('/login',     [MemberLoginController::class, 'showForm'])->name('login');
Route::post('/login',    [MemberLoginController::class, 'login']);
Route::match(['get', 'post'], '/logout', [MemberLoginController::class, 'logout'])->name('logout');

// Pendaftaran hanya untuk Member (Admin tidak bisa daftar)
Route::get('/register',  [MemberRegisterController::class, 'showForm'])->name('register');
Route::post('/register', [MemberRegisterController::class, 'register']);

// ─── Member Area (Protected) ─────────────────────────────────────────────────
Route::middleware(MemberAuthenticate::class)->group(function () {
    Route::get('/dashboard', [MemberController::class, 'dashboard'])->name('member.dashboard');
<<<<<<< Updated upstream
=======

    // Pembayaran Member (Tunai & QRIS)
    Route::get('/pembayaran', [MemberController::class, 'payments'])->name('member.payments');
    Route::post('/pembayaran', [MemberController::class, 'storePayment'])->name('member.payments.store');
    Route::post('/pembayaran/{payment}/selesai', [MemberController::class, 'completePayment'])->name('member.payments.complete');
    Route::get('/pembayaran/{payment}/bukti', [MemberController::class, 'paymentProof'])->name('member.payments.proof');
    Route::post('/pembayaran/{payment}/cancel', [MemberController::class, 'cancelPayment'])->name('member.payments.cancel');

    // Profile Member
    Route::get('/profile', [MemberController::class, 'profile'])->name('member.profile');
    Route::put('/profile', [MemberController::class, 'updateProfile'])->name('member.profile.update');
>>>>>>> Stashed changes
});

// ─── Admin Auth & Area (Terpisah di /admin/login) ─────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    // Halaman Login Khusus Admin
    Route::get('/login',  [AdminLoginController::class, 'showForm'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'login']);
    Route::match(['get', 'post'], '/logout', [AdminLoginController::class, 'logout'])->name('logout');

    // Admin protected routes
    Route::middleware(AdminAuthenticate::class)->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Members
        Route::get('/members',                   [MemberManageController::class, 'index'])->name('members.index');
        Route::get('/members/create',            [MemberManageController::class, 'create'])->name('members.create');
        Route::post('/members',                  [MemberManageController::class, 'store'])->name('members.store');
        Route::get('/members/{member}',          [MemberManageController::class, 'show'])->name('members.show');
        Route::get('/members/{member}/edit',     [MemberManageController::class, 'edit'])->name('members.edit');
        Route::put('/members/{member}',          [MemberManageController::class, 'update'])->name('members.update');
        Route::delete('/members/{member}',       [MemberManageController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{member}/checkin', [MemberManageController::class, 'checkin'])->name('members.checkin');

        // Payments
<<<<<<< Updated upstream
        Route::get('/payments',         [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create',  [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments',        [PaymentController::class, 'store'])->name('payments.store');
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
=======
        Route::get('/payments',                     [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create',              [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments',                    [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}/bukti',     [PaymentController::class, 'proof'])->name('payments.proof');
        Route::post('/payments/{payment}/bukti',    [PaymentController::class, 'uploadProof'])->name('payments.proof.upload');
        Route::patch('/payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
        Route::patch('/payments/{payment}/cancel',  [PaymentController::class, 'cancel'])->name('payments.cancel');
        Route::delete('/payments/{payment}',        [PaymentController::class, 'destroy'])->name('payments.destroy');
>>>>>>> Stashed changes

        // Check-ins
        Route::get('/check-ins',  [CheckInController::class, 'index'])->name('checkins.index');
        Route::post('/check-ins', [CheckInController::class, 'store'])->name('checkins.store');

        // Plans
        Route::get('/plans',              [MembershipPlanController::class, 'index'])->name('plans.index');
        Route::post('/plans',             [MembershipPlanController::class, 'store'])->name('plans.store');
        Route::put('/plans/{plan}',       [MembershipPlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{plan}',    [MembershipPlanController::class, 'destroy'])->name('plans.destroy');

        // Reminders
        Route::get('/reminders',                    [RenewalReminderController::class, 'index'])->name('reminders.index');
        Route::post('/reminders',                   [RenewalReminderController::class, 'store'])->name('reminders.store');
        Route::patch('/reminders/{reminder}/sent',  [RenewalReminderController::class, 'markSent'])->name('reminders.sent');
        Route::delete('/reminders/{reminder}',      [RenewalReminderController::class, 'destroy'])->name('reminders.destroy');

        // Google Sheets 2-Way Sync
        Route::get('/sheets',           [GoogleSheetsController::class, 'index'])->name('sheets.index');
        Route::post('/sheets/settings', [GoogleSheetsController::class, 'updateSettings'])->name('sheets.settings');
        Route::post('/sheets/pull',     [GoogleSheetsController::class, 'pull'])->name('sheets.pull');
        Route::post('/sheets/push',     [GoogleSheetsController::class, 'push'])->name('sheets.push');
        Route::post('/sheets/sync',     [GoogleSheetsController::class, 'sync'])->name('sheets.sync');
        Route::post('/sheets/test',     [GoogleSheetsController::class, 'test'])->name('sheets.test');
    });
});
