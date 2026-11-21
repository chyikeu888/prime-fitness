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
}
