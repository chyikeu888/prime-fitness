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

    public function test_workout_recommendation_is_integrated_in_member_dashboard(): void
    {
        $this->get('/rekomendasi-workout')->assertStatus(404);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-0002',
            'full_name' => 'noviana',
            'email' => 'noviana@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('secret1234'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($member, 'member')->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Paket Membership');
        $response->assertSee('REKOMENDASI');
        $response->assertSee('WORKOUT');
        $response->assertSee('SESUAIKAN LATIHANMU');
        $response->assertSee('DUMBBELL BENCH PRESS');
        $response->assertSee('INCLINE DUMBBELL PRESS');
        $response->assertSee('DUMBBELL FLY');
        $response->assertSee('3 set × 10–12 repetisi');
        $response->assertSee('Centang latihan setelah selesai dilakukan.');
        $response->assertDontSee('Lihat Detail');
    }

    public function test_integrated_member_page_syncs_two_way_without_duplicates(): void
    {
        $this->get('/admin/google-sheets/members')->assertStatus(404);

        $admin = Admin::create([
            'name' => 'Admin Sheets',
            'email' => 'adminsheets@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')
                ->andReturn([
                    'created' => 2,
                    'updated' => 0,
                    'skipped' => 0,
                    'total_sheets' => 2,
                ]);
        });

        $response = $this->actingAs($admin, 'admin')->get('/admin/members');
        $response->assertStatus(200);
        $response->assertSee('Semua Member');
        $response->assertSee('Sinkronkan Sheets');
        $response->assertSee('DAFTAR_MEMBER_PRIME_FITNESS');

        $syncResponse = $this->actingAs($admin, 'admin')->post('/admin/members/sync');
        $syncResponse->assertRedirect(route('admin.members.index'));
        $syncResponse->assertSessionHas('success');
    }

    public function test_members_are_ordered_from_smallest_to_largest_like_spreadsheet(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Order',
            'email' => 'adminorder@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $plan = MembershipPlan::first();

        // Buat urutan acak agar memastikan query mengurutkan 0 -> 001 -> 10 -> PRM-2026-0001
        Member::create([
            'member_code' => '10',
            'full_name' => 'MEMBER SEPULUH',
            'phone' => '081200000010',
            'password' => Hash::make('pass1234'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'active',
            'payment_status' => 'paid',
        ]);
        Member::create([
            'member_code' => 'PRM-2026-0001',
            'full_name' => 'MEMBER WEBSITE',
            'phone' => '081200000099',
            'password' => Hash::make('pass1234'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
        Member::create([
            'member_code' => '0',
            'full_name' => 'MEMBER NOL',
            'phone' => '081200000000',
            'password' => Hash::make('pass1234'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);
        Member::create([
            'member_code' => '001',
            'full_name' => 'MEMBER SATU',
            'phone' => '081200000001',
            'password' => Hash::make('pass1234'),
            'category' => 'general',
            'plan_id' => $plan->id,
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')->andReturn([
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'total_sheets' => 0,
            ]);
        });

        $response = $this->actingAs($admin, 'admin')->get('/admin/members');
        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'MEMBER NOL',
            'MEMBER SATU',
            'MEMBER SEPULUH',
            'MEMBER WEBSITE',
        ]);
    }

    public function test_member_registration_triggers_google_sheets_upsert(): void
    {
        $plan = MembershipPlan::first();
        $email = 'syncmember_' . uniqid() . '@example.com';

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember')
                ->once()
                ->with(\Mockery::type(Member::class));
        });

        $response = $this->post('/register', [
            'full_name' => 'Member Sync Test',
            'birth_date' => '2000-02-20',
            'address' => 'Jl. Melati No. 10',
            'email' => $email,
            'phone' => '081299887766',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_id' => $plan->id,
            'category' => 'general',
            'consent' => '1',
        ]);

        $response->assertRedirect(route('member.dashboard'));
        $this->assertDatabaseHas('members', ['email' => $email]);
    }
}
