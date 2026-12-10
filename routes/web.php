<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\Auth\MemberRegisterController;
use App\Http\Controllers\Auth\UnifiedLoginController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\MemberAnalyticsController;
use App\Http\Controllers\Admin\MemberManageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\MembershipPlanController;
use App\Http\Controllers\Admin\RenewalReminderController;
use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\MemberAuthenticate;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleSheetsController;

// ─── Public ──────────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// ─── Unified Auth (Satu Halaman Login untuk Admin & Member) ──────────────────
Route::get('/login',  [UnifiedLoginController::class, 'showForm'])->name('login');
Route::post('/login', [UnifiedLoginController::class, 'login']);
Route::match(['get', 'post'], '/logout', [UnifiedLoginController::class, 'logout'])->name('logout');

// Pendaftaran akun hanya untuk Member
Route::get('/register',  [MemberRegisterController::class, 'showForm'])->name('register');
Route::post('/register', [MemberRegisterController::class, 'register']);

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
        Route::delete('/members/{member}',       [MemberManageController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{member}/checkin', [MemberManageController::class, 'checkin'])->name('members.checkin');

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

        // Plans
        Route::get('/plans',           [MembershipPlanController::class, 'index'])->name('plans.index');
        Route::post('/plans',          [MembershipPlanController::class, 'store'])->name('plans.store');
        Route::put('/plans/{plan}',    [MembershipPlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{plan}', [MembershipPlanController::class, 'destroy'])->name('plans.destroy');

        // Member Analytics
        Route::get('/analytics', [MemberAnalyticsController::class, 'index'])->name('analytics.index');
        Route::post('/analytics/send-reminder', [MemberAnalyticsController::class, 'sendReminder'])->name('analytics.send-reminder');

        // Reminders
        Route::get('/reminders',                   [RenewalReminderController::class, 'index'])->name('reminders.index');
        Route::post('/reminders',                  [RenewalReminderController::class, 'store'])->name('reminders.store');
        Route::patch('/reminders/{reminder}/sent', [RenewalReminderController::class, 'markSent'])->name('reminders.sent');
        Route::delete('/reminders/{reminder}',     [RenewalReminderController::class, 'destroy'])->name('reminders.destroy');
    });

    Route::get('/test-google-sheets', [
        GoogleSheetsController::class,
        'test',
    ]);
});