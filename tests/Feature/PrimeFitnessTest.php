<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PrimeFitnessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (MembershipPlan::count() === 0) {
            $this->seed();
        }
    }

    public function test_landing_page_can_be_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Prime Fitness Studio');
        $response->assertSee('TEMPAT');
        $response->assertSee('LATIHAN');
    }

    public function test_member_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SELAMAT');
        $response->assertSee('Member Login');
        $response->assertSee('MASUK');
    }

    public function test_member_can_login_from_member_login_page(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-TEST1',
            'full_name' => 'Member Test',
            'email' => 'membertest@example.com',
            'phone' => '081234567899',
            'password' => Hash::make('memberpass123'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $response = $this->post('/login', [
            'email' => 'membertest@example.com',
            'password' => 'memberpass123',
        ]);

        $response->assertRedirect(route('member.dashboard'));
        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_admin_login_page_is_separated(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('ADMIN');
        $response->assertSee('MASUK');
    }

    public function test_admin_can_login_from_admin_login_page(): void
    {
        $admin = Admin::firstOrCreate(
            ['email' => 'admintest@primefitness.id'],
            ['name' => 'Admin Test', 'password' => Hash::make('adminpass123')]
        );

        $response = $this->post('/admin/login', [
            'email' => 'admintest@primefitness.id',
            'password' => 'adminpass123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_register_page_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('BUAT');
        $response->assertSee('AKUN');
    }

    public function test_member_can_register_new_account(): void
    {
        $plan = MembershipPlan::first();
        $email = 'newmember_' . uniqid() . '@example.com';

        $response = $this->post('/register', [
            'full_name' => 'Calon Member',
            'birth_date' => '2001-05-10',
            'address' => 'Jl. Kenanga No. 45',
            'email' => $email,
            'phone' => '081211112222',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_id' => $plan->id,
            'category' => 'general',
            'consent' => '1',
        ]);

        $response->assertRedirect(route('member.dashboard'));
        $this->assertDatabaseHas('members', ['email' => $email]);
        $this->assertDatabaseMissing('admins', ['email' => $email]);
    }

    public function test_admin_email_cannot_register_as_member(): void
    {
        $admin = Admin::firstOrCreate(
            ['email' => 'superadmin@primefitness.id'],
            ['name' => 'Super Admin', 'password' => Hash::make('admin123')]
        );

        $plan = MembershipPlan::first();

        $response = $this->from('/register')->post('/register', [
            'full_name' => 'Hacker Admin',
            'birth_date' => '2000-01-01',
            'address' => 'Jl. Rusak',
            'email' => 'superadmin@primefitness.id',
            'phone' => '081299998888',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_id' => $plan->id,
            'category' => 'general',
            'consent' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
    }

    public function test_member_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('login'));
    }

    public function test_admin_dashboard_requires_authentication(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect(route('admin.login'));
    }

    public function test_member_payment_nav_is_placed_between_beranda_and_profil(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => '9001',
            'full_name' => 'Rafi Pembayaran',
            'email' => 'rafipay@example.com',
            'phone' => '081200009001',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        foreach (['/dashboard', '/pembayaran', '/profile'] as $url) {
            $response = $this->actingAs($member, 'member')->get($url);
            $response->assertOk();
            $response->assertSeeInOrder(['Beranda', 'Pembayaran', 'Profil']);
        }
    }

    public function test_member_qris_payment_syncs_two_way_with_database_and_admin(): void
    {
        $this->get('/pembayaran')->assertRedirect(route('login'));

        $admin = Admin::create([
            'name' => 'Admin QRIS',
            'email' => 'adminqris@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $plan = MembershipPlan::orderBy('duration_months')->first();
        $secondPlan = MembershipPlan::orderByDesc('duration_months')->first();

        $member = Member::create([
            'member_code' => '9002',
            'full_name' => 'Andi QRIS',
            'email' => 'andiqris@example.com',
            'phone' => '081200009002',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'student',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        // 1. Halaman pembayaran menampilkan opsi Tunai, QRIS, area QRIS kosong, dan TIDAK ada Choose File di halaman member
        $page = $this->actingAs($member, 'member')->get('/pembayaran');
        $page->assertOk();
        $page->assertSee('PROSES');
        $page->assertSee('PEMBAYARAN');
        $page->assertSeeInOrder(['Tunai', 'QRIS']);
        $page->assertSee('id="qrisEmptySlot"', false);
        $page->assertDontSee('type="file"', false);

        // 2. Member membuat tagihan pembayaran QRIS -> tersimpan ke tabel payments, belum muncul layar selesai penuh
        $createRes = $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $secondPlan->id,
            'method'  => 'qris',
        ]);
        $createRes->assertRedirect('/pembayaran');
        $createRes->assertSessionHas('success');

        $pendingView = $this->actingAs($member, 'member')->get('/pembayaran');
        $pendingView->assertOk();
        $pendingView->assertSee('Pembayaran Selesai');
        $pendingView->assertDontSee('id="qrisFullscreenSuccess"', false);
        $pendingView->assertDontSee('type="file"', false);

        $payment = \App\Models\Payment::where('member_id', $member->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('qris', $payment->method);
        $this->assertSame('pending', $payment->status);
        $this->assertSame($secondPlan->id, $payment->plan_id);
        $this->assertSame($secondPlan->student_price, $payment->amount);

        // 2b. Member menekan "Pembayaran Selesai" -> muncul overlay selayar penuh dengan ceklis besar
        $completeRes = $this->actingAs($member, 'member')->post("/pembayaran/{$payment->id}/selesai");
        $completeRes->assertRedirect('/pembayaran');

        $payment->refresh();
        $this->assertNotNull($payment->member_confirmed_at);

        $expectedNominal = 'Rp' . number_format($secondPlan->student_price, 0, ',', '.');
        $expectedMessage = "🔔 Pembayaran QRIS Baru! Member: {$member->full_name} | Paket: {$secondPlan->name} | Nominal: {$expectedNominal}. Silakan cek mutasi & verifikasi ke Admin dengan cara menunjukan bukti kepada admin.";

        $fullscreenView = $this->actingAs($member, 'member')->get('/pembayaran');
        $fullscreenView->assertOk();
        $fullscreenView->assertSee('id="qrisFullscreenSuccess"', false);
        $fullscreenView->assertSee('qris-fullscreen-check', false);
        $fullscreenView->assertSee($expectedMessage);

        // Tidak boleh membuat tagihan ganda selagi ada yang pending
        $dupRes = $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'method'  => 'cash',
        ]);
        $dupRes->assertRedirect('/pembayaran');
        $dupRes->assertSessionHas('error');
        $this->assertSame(1, \App\Models\Payment::where('member_id', $member->id)->count());

        // 3. Admin mengunggah foto bukti pembayaran dari m-banking user -> terhubung ke riwayat pembayaran admin & member
        \Illuminate\Support\Facades\Storage::fake('public');
        $proofFile = \Illuminate\Http\UploadedFile::fake()->image('bukti-mbanking.png', 400, 400);

        $adminUploadRes = $this->actingAs($admin, 'admin')->post("/admin/payments/{$payment->id}/bukti", [
            'payment_proof' => $proofFile,
        ]);
        $adminUploadRes->assertSessionHas('success');

        $payment->refresh();
        $this->assertNotNull($payment->proof_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($payment->proof_path);

        // Admin dan Member pemilik bisa melihat bukti
        $this->actingAs($admin, 'admin')->get("/admin/payments/{$payment->id}/bukti")->assertOk();
        $this->actingAs($member, 'member')->get("/pembayaran/{$payment->id}/bukti")->assertOk();

        // Tagihan & bukti pembayaran muncul di Admin Riwayat Pembayaran (/admin/payments & /admin/members/{id})
        $adminIndex = $this->actingAs($admin, 'admin')->get('/admin/payments');
        $adminIndex->assertOk();
        $adminIndex->assertSee($payment->reference);
        $adminIndex->assertSee('Sudah dibayar member');
        $adminIndex->assertSee('Lihat Bukti');
        $adminIndex->assertSee('Konfirmasi Lunas');

        $adminMemberShow = $this->actingAs($admin, 'admin')->get("/admin/members/{$member->id}");
        $adminMemberShow->assertOk();
        $adminMemberShow->assertSee($payment->reference);
        $adminMemberShow->assertSee('Lihat Bukti');

        // 4. Admin konfirmasi lunas -> update payments, members, & upsert Google Sheets
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) use ($member) {
            $mock->shouldReceive('upsertMember')
                ->once()
                ->with(\Mockery::on(fn ($m) => (int) $m->id === (int) $member->id && $m->payment_status === 'paid'));
        });

        $approveRes = $this->actingAs($admin, 'admin')->patch("/admin/payments/{$payment->id}/approve");
        $approveRes->assertSessionHas('success');

        $payment->refresh();
        $member->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('paid', $member->payment_status);
        $this->assertSame($secondPlan->id, $member->plan_id);
        $this->assertSame('active', $member->status);

        // 5. Status Lunas dan riwayat pembayaran langsung tampil di web pembayaran member
        $memberAfter = $this->actingAs($member, 'member')->get('/pembayaran');
        $memberAfter->assertOk();
        $memberAfter->assertSee('Status Pembayaran: Lunas');
        $memberAfter->assertSee($payment->reference);
        $memberAfter->assertSee('Lunas');

        // 6. Member juga dapat memilih metode Tunai
        $cashRes = $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'method'  => 'cash',
        ]);
        $cashRes->assertRedirect('/pembayaran');
        $cashRes->assertSessionHas('success');

        $cashPayment = \App\Models\Payment::where('member_id', $member->id)
            ->where('method', 'cash')
            ->first();
        $this->assertNotNull($cashPayment);
        $this->assertSame('pending', $cashPayment->status);
    }

    public function test_member_can_cancel_pending_qris_payment_only_for_themselves(): void
    {
        $plan = MembershipPlan::first();
        $owner = Member::create([
            'member_code' => '9003',
            'full_name' => 'Pemilik Tagihan',
            'email' => 'owner9003@example.com',
            'phone' => '081200009003',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $other = Member::create([
            'member_code' => '9004',
            'full_name' => 'Member Lain',
            'email' => 'other9004@example.com',
            'phone' => '081200009004',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $payment = \App\Models\Payment::create([
            'reference' => \App\Models\Payment::generateReference(),
            'member_id' => $owner->id,
            'plan_id' => $plan->id,
            'amount' => $plan->general_price,
            'status' => 'pending',
            'method' => 'qris',
            'period_start' => today(),
            'period_end' => today()->addMonths($plan->duration_months),
        ]);

        $this->actingAs($other, 'member')
            ->post("/pembayaran/{$payment->id}/cancel")
            ->assertStatus(403);

        $this->actingAs($owner, 'member')
            ->post("/pembayaran/{$payment->id}/cancel")
            ->assertRedirect('/pembayaran')
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $payment->fresh()->status);
    }
}
