<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\MembershipPlan;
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

    public function test_database_seeder_does_not_create_any_accounts(): void
    {
        $this->assertDatabaseCount('admins', 0);
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('membership_plans', 3);
    }

    public function test_landing_page_can_be_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Prime Fitness Studio');
        $response->assertSee('TEMPAT');
        $response->assertSee('LATIHAN');
    }

    public function test_unified_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SELAMAT');
        $response->assertSee('Akses Akun');
        $response->assertSee('MASUK');
    }

    public function test_separate_admin_login_page_is_removed(): void
    {
        $this->get('/admin/login')->assertStatus(404);
    }

    public function test_member_can_login_from_unified_login_page(): void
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
        $this->assertGuest('admin');
    }

    public function test_admin_can_login_from_same_unified_login_page(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Test',
            'email' => 'admintest@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admintest@example.com',
            'password' => 'adminpass123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('member');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $plan = MembershipPlan::first();
        Member::create([
            'member_code' => 'PRM-2026-TEST2',
            'full_name' => 'Member Wrong Pass',
            'email' => 'memberwrong@example.com',
            'phone' => '081234567800',
            'password' => Hash::make('correctpass'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        Admin::create([
            'name' => 'Admin Invalid',
            'email' => 'admininvalid@example.com',
            'password' => Hash::make('realpassword'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'memberwrong@example.com',
            'password' => 'wrongpass',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->from('/login')->post('/login', [
            'email' => 'admininvalid@example.com',
            'password' => 'wrongpassword',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->from('/login')->post('/login', [
            'email' => 'notfound@example.com',
            'password' => 'anypass',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest('member');
        $this->assertGuest('admin');
    }

    public function test_roles_are_isolated_on_dashboards(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-ROLE1',
            'full_name' => 'Role Member',
            'email' => 'rolemember@example.com',
            'phone' => '081211110000',
            'password' => Hash::make('memberpass123'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $admin = Admin::create([
            'name' => 'Role Admin',
            'email' => 'roleadmin@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        // Member tidak boleh mengakses dashboard admin
        $this->actingAs($member, 'member')->get('/admin/dashboard')->assertRedirect(route('login'));
        auth('member')->logout();

        // Admin tidak boleh mengakses dashboard member
        $this->actingAs($admin, 'admin')->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_logout_clears_member_and_admin_sessions(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-LOG1',
            'full_name' => 'Logout Member',
            'email' => 'logoutmember@example.com',
            'phone' => '081222223333',
            'password' => Hash::make('memberpass123'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($member, 'member')
            ->post('/logout')
            ->assertRedirect(route('home'));
        $this->assertGuest('member');

        $admin = Admin::create([
            'name' => 'Logout Admin',
            'email' => 'logoutadmin@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/admin/logout')
            ->assertRedirect(route('login'));
        $this->assertGuest('admin');
    }

    public function test_register_page_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('BUAT');
        $response->assertSee('AKUN');
    }

    public function test_member_can_register_new_account_with_hashed_password(): void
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

        $member = Member::where('email', $email)->first();
        $this->assertTrue(Hash::check('secret1234', $member->password));
    }

    public function test_admin_email_cannot_register_as_member(): void
    {
        Admin::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $plan = MembershipPlan::first();

        $response = $this->from('/register')->post('/register', [
            'full_name' => 'Hacker Admin',
            'birth_date' => '2000-01-01',
            'address' => 'Jl. Rusak',
            'email' => 'superadmin@example.com',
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
        $response->assertRedirect(route('login'));
    }
}
