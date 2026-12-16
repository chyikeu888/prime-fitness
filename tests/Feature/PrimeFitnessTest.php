<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\PersonalTrainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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

        Http::fake([
            '*/options' => Http::response([], 200),
            '*/recommend' => Http::response([
                'count' => 3,
                'recommendations' => [
                    [
                        'rank' => 1,
                        'exercise' => 'Dumbbell Bench Press',
                        'target_muscle' => 'Chest',
                        'exercise_type' => 'Strength',
                        'equipment' => 'Dumbbell',
                        'level' => 'Beginner',
                        'rating' => 8.9,
                        'similarity' => 0.9439,
                    ],
                    [
                        'rank' => 2,
                        'exercise' => 'Incline Dumbbell Press',
                        'target_muscle' => 'Chest',
                        'exercise_type' => 'Strength',
                        'equipment' => 'Dumbbell',
                        'level' => 'Beginner',
                        'rating' => 8.5,
                        'similarity' => 0.9439,
                    ],
                    [
                        'rank' => 3,
                        'exercise' => 'Dumbbell Fly',
                        'target_muscle' => 'Chest',
                        'exercise_type' => 'Strength',
                        'equipment' => 'Dumbbell',
                        'level' => 'Beginner',
                        'rating' => 8.3,
                        'similarity' => 0.9439,
                    ],
                ],
            ], 200),
        ]);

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

    public function test_member_dashboard_fetches_workout_recommendations_from_api(): void
    {
        Http::fake([
            '*/options' => Http::response([], 200),
            '*/recommend' => Http::response([
                'preferences' => [
                    'BodyPart' => ['Lower Body'],
                    'Level' => ['Beginner'],
                    'Equipment' => ['Leg Press Machine'],
                    'Type' => ['Strength'],
                ],
                'count' => 2,
                'recommendations' => [
                    [
                        'rank' => 1,
                        'exercise' => 'Single-Leg Press',
                        'target_muscle' => 'Quadriceps',
                        'exercise_type' => 'Strength',
                        'equipment' => 'Machine',
                        'level' => 'Intermediate',
                        'rating' => 9.6,
                        'similarity' => 0.7911,
                    ],
                    [
                        'rank' => 2,
                        'exercise' => 'Leg Press',
                        'target_muscle' => 'Quadriceps',
                        'exercise_type' => 'Strength',
                        'equipment' => 'Machine',
                        'level' => 'Intermediate',
                        'rating' => 8.8,
                        'similarity' => 0.7911,
                    ],
                ],
            ], 200),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-9001',
            'full_name' => 'Workout Tester',
            'birth_date' => '1998-05-15',
            'address' => 'Jl. Sudirman No. 1',
            'email' => 'workout_' . uniqid() . '@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'registration_date' => now()->toDateString(),
            'start_date' => now()->toDateString(),
            'expired_date' => now()->addDays(30)->toDateString(),
            'membership_status' => 'active',
        ]);

        $response = $this->actingAs($member, 'member')
            ->get('/dashboard?muscle=Lower+Body&level=Beginner&equipment=Leg+Press+Machine&type=Strength');

        $response->assertOk();
        $response->assertSee('SINGLE-LEG PRESS');
        $response->assertSee('LEG PRESS');
        $response->assertSee('2 rekomendasi berdasarkan pilihanmu.');
        $response->assertSee('Semua Peralatan');
        $response->assertDontSee('workout-thumb');

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/recommend')
                && $request['body_part'] === 'Lower Body'
                && $request['level'] === 'Beginner'
                && $request['equipment'] === 'Leg Press Machine'
                && $request['exercise_type'] === 'Strength'
                && $request['strict_filters'] === true
                && $request['top_n'] === 5;
        });
    }

    public function test_member_dashboard_resets_unavailable_equipment_and_handles_empty_results(): void
    {
        Http::fake([
            '*/options' => Http::response([], 200),
            '*/recommend' => Http::response([
                'preferences' => [
                    'BodyPart' => ['Forearms'],
                    'Level' => ['Expert'],
                    'Type' => ['Strength'],
                ],
                'count' => 0,
                'recommendations' => [],
            ], 200),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-9003',
            'full_name' => 'Workout Empty',
            'birth_date' => '1998-05-15',
            'address' => 'Jl. Sudirman No. 3',
            'email' => 'empty_' . uniqid() . '@example.com',
            'phone' => '081234567892',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'registration_date' => now()->toDateString(),
            'start_date' => now()->toDateString(),
            'expired_date' => now()->addDays(30)->toDateString(),
            'membership_status' => 'active',
        ]);

        // Machine is not available for Forearms in megaGymDataset.csv, so equipment resets to 'all' (null in API payload)
        $response = $this->actingAs($member, 'member')
            ->get('/dashboard?muscle=Forearms&level=Expert&equipment=Machine&type=Strength');

        $response->assertOk();
        $response->assertSee('Tidak ada latihan yang cocok dengan kombinasi filter yang dipilih.');
        $response->assertDontSee('DUMBBELL BENCH PRESS');

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/recommend')
                && $request['body_part'] === 'Forearms'
                && $request['level'] === 'Expert'
                && $request['equipment'] === null
                && $request['exercise_type'] === 'Strength'
                && $request['strict_filters'] === true;
        });
    }

    public function test_member_dashboard_falls_back_gracefully_when_workout_api_is_unavailable(): void
    {
        Http::fake([
            '*/options' => Http::response([], 500),
            '*/recommend' => Http::response(['detail' => 'Service unavailable'], 500),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-9002',
            'full_name' => 'Workout Fallback',
            'birth_date' => '1998-05-15',
            'address' => 'Jl. Sudirman No. 2',
            'email' => 'fallback_' . uniqid() . '@example.com',
            'phone' => '081234567891',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'registration_date' => now()->toDateString(),
            'start_date' => now()->toDateString(),
            'expired_date' => now()->addDays(30)->toDateString(),
            'membership_status' => 'active',
        ]);

        $response = $this->actingAs($member, 'member')->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('DUMBBELL BENCH PRESS');
        $response->assertSee('Gagal mengambil rekomendasi dari API Python');
    }

    public function test_member_profile_displays_bmi_safely_and_persists_height_weight_gender(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => 'PRM-2026-9010',
            'full_name' => 'Profile Tester',
            'birth_date' => '1999-03-10',
            'address' => 'Jl. Merdeka No. 5',
            'email' => 'profile_' . uniqid() . '@example.com',
            'phone' => '081234567800',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // 1. Tampilan awal sebelum tinggi/berat diisi (fallback aman)
        $emptyResponse = $this->actingAs($member, 'member')->get('/profile');
        $emptyResponse->assertOk();
        $emptyResponse->assertSee('Belum Diukur');

        // 2. Submit update profil dengan gender, height_cm, dan weight_kg
        $updateResponse = $this->actingAs($member, 'member')->put('/profile', [
            'full_name' => 'Profile Tester Updated',
            'phone' => '081234567899',
            'gender' => 'female',
            'height_cm' => 165,
            'weight_kg' => 58,
        ]);

        $updateResponse->assertRedirect(route('member.profile'));

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'full_name' => 'Profile Tester Updated',
            'gender' => 'female',
            'height_cm' => 165.0,
            'weight_kg' => 58.0,
        ]);

        // 3. Tampilan setelah submit (BMI 21.3 -> Normal, key 'normal')
        $afterResponse = $this->actingAs($member->fresh(), 'member')->get('/profile');
        $afterResponse->assertOk();
        $afterResponse->assertSee('profile-bmi-badge--normal');
        $afterResponse->assertSee('Normal');
        $afterResponse->assertSee('21.3');
    }

    public function test_new_member_registration_continues_sequential_numeric_member_code(): void
    {
        $plan = MembershipPlan::first();

        Member::create([
            'member_code' => 'PRM-2026-0001',
            'full_name' => 'Legacy Member',
            'email' => 'legacy_' . uniqid() . '@example.com',
            'phone' => '081200000001',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        Member::create([
            'member_code' => '1346',
            'full_name' => 'Last Existing Member',
            'email' => 'last1346_' . uniqid() . '@example.com',
            'phone' => '081200001346',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember')
                ->twice()
                ->with(\Mockery::type(Member::class));
        });

        $email1 = 'member1347_' . uniqid() . '@example.com';
        $this->post('/register', [
            'full_name' => 'Member Baru 1',
            'birth_date' => '2000-01-15',
            'address' => 'Jl. Mawar No. 1',
            'email' => $email1,
            'phone' => '081211111347',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_id' => $plan->id,
            'category' => 'general',
            'consent' => '1',
        ])->assertRedirect(route('member.dashboard'));

        $this->app['auth']->guard('member')->logout();

        $email2 = 'member1348_' . uniqid() . '@example.com';
        $this->post('/register', [
            'full_name' => 'Member Baru 2',
            'birth_date' => '2000-02-15',
            'address' => 'Jl. Mawar No. 2',
            'email' => $email2,
            'phone' => '081211111348',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_id' => $plan->id,
            'category' => 'general',
            'consent' => '1',
        ])->assertRedirect(route('member.dashboard'));

        $this->assertDatabaseHas('members', ['email' => $email1, 'member_code' => '1347']);
        $this->assertDatabaseHas('members', ['email' => $email2, 'member_code' => '1348']);
        $this->assertDatabaseHas('members', ['member_code' => 'PRM-2026-0001']);
        $this->assertDatabaseHas('members', ['member_code' => '1346']);
    }

    public function test_admin_dashboard_syncs_from_google_sheets_with_30s_cache_and_computes_stats(): void
    {
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');

        $admin = Admin::create([
            'name' => 'Admin Dashboard',
            'email' => 'admindash_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) use ($plan) {
            $mock->shouldReceive('syncFromSheets')
                ->once()
                ->andReturnUsing(function () use ($plan) {
                    $activeMember = Member::create([
                        'member_code' => '2001',
                        'full_name' => 'Aktif Member',
                        'phone' => '081200002001',
                        'password' => Hash::make('secret1234'),
                        'plan_id' => $plan->id,
                        'category' => 'general',
                        'end_date' => now()->addDays(15)->toDateString(),
                        'status' => 'active',
                        'payment_status' => 'paid',
                    ]);

                    Member::create([
                        'member_code' => '2002',
                        'full_name' => 'Hampir Habis Member',
                        'phone' => '081200002002',
                        'password' => Hash::make('secret1234'),
                        'plan_id' => $plan->id,
                        'category' => 'general',
                        'end_date' => now()->addDays(5)->toDateString(),
                        'status' => 'expiring',
                        'payment_status' => 'paid',
                    ]);

                    Member::create([
                        'member_code' => '2003',
                        'full_name' => 'Belum Bayar Member',
                        'phone' => '081200002003',
                        'password' => Hash::make('secret1234'),
                        'plan_id' => $plan->id,
                        'category' => 'general',
                        'end_date' => now()->subDays(3)->toDateString(),
                        'status' => 'expired',
                        'payment_status' => 'unpaid',
                    ]);

                    \App\Models\CheckIn::create([
                        'member_id' => $activeMember->id,
                        'checked_in_at' => now(),
                        'access_status' => 'allowed',
                    ]);

                    return ['created' => 3, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 3];
                });
        });

        $response = $this->actingAs($admin, 'admin')->get('/admin/dashboard');
        $response->assertOk();
        $response->assertViewHas('stats', function ($stats) {
            return $stats['total_active'] === 2
                && $stats['expiring'] === 1
                && $stats['checkins_today'] === 1
                && $stats['expired'] === 1
                && $stats['unpaid'] === 1;
        });

        // Request kedua dalam 30 detik memakai cache (tidak memanggil syncFromSheets lagi)
        $this->actingAs($admin, 'admin')->get('/admin/dashboard')->assertOk();
    }

    public function test_admin_dashboard_falls_back_to_database_when_google_sheets_fails(): void
    {
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');

        $admin = Admin::create([
            'name' => 'Admin Fallback',
            'email' => 'adminfallback_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();
        Member::create([
            'member_code' => '2004',
            'full_name' => 'DB Existing Member',
            'phone' => '081200002004',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => now()->addDays(10)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')
                ->once()
                ->andThrow(new \RuntimeException('Koneksi Google Sheets timeout'));
        });

        $response = $this->actingAs($admin, 'admin')->get('/admin/dashboard');
        $response->assertOk();
        $response->assertSee('Sinkronisasi Google Sheets sementara tidak tersedia');
        $response->assertViewHas('stats', function ($stats) {
            return $stats['total_active'] === 1;
        });
    }

    public function test_days_remaining_matches_calendar_days_regardless_of_time_of_day(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 10:15:05'));

        $member = new Member([
            'start_date' => '2026-12-04',
            'end_date'   => '2027-01-04',
        ]);

        $this->assertSame(25, $member->days_remaining);
        $this->travelBack();
    }

    public function test_admin_analytics_requires_authentication(): void
    {
        $this->get('/admin/analytics')->assertRedirect(route('login'));
    }

    public function test_admin_analytics_syncs_sheets_with_30s_cache_and_computes_exact_segments(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 10:25:00'));
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');

        $admin = Admin::create([
            'name' => 'Admin Analytics',
            'email' => 'adminanalytics_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) use ($plan) {
            $mock->shouldReceive('syncFromSheets')
                ->once()
                ->andReturnUsing(function () use ($plan) {
                    $dates = [
                        '3001' => '2026-12-20', // +10 hari -> Aktif (>3)
                        '3002' => '2026-12-12', // +2 hari  -> Segera Berakhir (0-3)
                        '3003' => '2026-12-08', // -2 hari  -> Baru Kedaluwarsa (1-5)
                        '3004' => '2026-11-30', // -10 hari -> Tidak Aktif (6-20)
                        '3005' => '2026-11-01', // -39 hari -> Kedaluwarsa Lama (>20)
                        '3006' => null,         // kosong   -> Belum Lengkap
                    ];

                    foreach ($dates as $code => $endDate) {
                        Member::create([
                            'member_code' => $code,
                            'full_name' => 'Analytics ' . $code,
                            'phone' => '08120000' . $code,
                            'password' => Hash::make('secret1234'),
                            'plan_id' => $plan->id,
                            'category' => 'general',
                            'end_date' => $endDate,
                            'status' => 'active',
                            'payment_status' => 'paid',
                        ]);
                    }

                    return ['created' => 6, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 6];
                });
        });

        $response = $this->actingAs($admin, 'admin')->get('/admin/analytics');
        $response->assertOk();
        $response->assertSee('Reminder');
        $response->assertSee('Status Keanggotaan');
        $response->assertSee('Segmentasi Masa Keanggotaan');
        $response->assertSee('Prioritas Tindak Lanjut');
        $response->assertSee('Baru Expired');
        $response->assertSee('Expired Lama');
        $response->assertSee('TINGGI');
        $response->assertSee('SEDANG');
        $response->assertSee('NORMAL');
        $response->assertSee('tanggal berakhir kosong atau belum lengkap');

        $response->assertViewHas('totalMembers', 6);
        $response->assertViewHas('activeCount', 2);
        $response->assertViewHas('expiredCount', 3);
        $response->assertViewHas('expiringSoonCount', 1);
        $response->assertViewHas('incompleteCount', 1);

        // Request kedua dalam 30 detik tidak memanggil syncFromSheets lagi
        $this->actingAs($admin, 'admin')->get('/admin/analytics')->assertOk();

        $this->travelBack();
    }

    public function test_admin_analytics_falls_back_to_database_when_google_sheets_fails(): void
    {
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');

        $admin = Admin::create([
            'name' => 'Admin Analytics Fallback',
            'email' => 'adminanalyticsfb_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();
        Member::create([
            'member_code' => '3010',
            'full_name' => 'Existing Analytics Member',
            'phone' => '081200003010',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => now()->addDays(10)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')
                ->once()
                ->andThrow(new \RuntimeException('Sheets tidak terjangkau'));
        });

        $response = $this->actingAs($admin, 'admin')->get('/admin/analytics');
        $response->assertOk();
        $response->assertSee('Sinkronisasi Google Sheets sementara tidak tersedia');
        $response->assertViewHas('totalMembers', 1);
        $response->assertViewHas('activeCount', 1);
    }

    public function test_admin_analytics_stat_cards_filter_search_and_paginate_members(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 10:30:00'));
        \Illuminate\Support\Facades\Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));

        $admin = Admin::create([
            'name' => 'Admin Analytics Filter',
            'email' => 'adminfilter_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        // 2 aktif (1 >3 hari, 1 segera berakhir 0-3 hari), 18 kedaluwarsa (untuk uji pagination >15)
        Member::create([
            'member_code' => '4001',
            'full_name' => 'Aktif Panjang',
            'phone' => '081200004001',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-20',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        Member::create([
            'member_code' => '4002',
            'full_name' => 'Segera Habis Budi',
            'phone' => '081200004002',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-12',
            'status' => 'expiring',
            'payment_status' => 'paid',
        ]);

        for ($i = 1; $i <= 18; $i++) {
            Member::create([
                'member_code' => (string) (4100 + $i),
                'full_name' => 'Expired Member ' . $i,
                'phone' => '08120000' . (4100 + $i),
                'password' => Hash::make('secret1234'),
                'plan_id' => $plan->id,
                'category' => 'general',
                'end_date' => '2026-11-20',
                'status' => 'expired',
                'payment_status' => 'unpaid',
            ]);
        }

        // Klik kartu Segera Berakhir
        $expiringRes = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expiring');
        $expiringRes->assertOk();
        $expiringRes->assertSee('Daftar Segera Berakhir (0–3 Hari)');
        $expiringRes->assertSee('Segera Habis Budi');
        $expiringRes->assertDontSee('Aktif Panjang');
        $expiringRes->assertDontSee('Expired Member 1');

        // Klik kartu Member Aktif (mencakup >3 hari & 0-3 hari)
        $activeRes = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=active');
        $activeRes->assertOk();
        $activeRes->assertSee('Aktif Panjang');
        $activeRes->assertSee('Segera Habis Budi');
        $activeRes->assertDontSee('Expired Member 1');

        // Klik kartu Kedaluwarsa + pagination halaman 2
        $expiredPage2 = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expired&page=2');
        $expiredPage2->assertOk();
        $expiredPage2->assertSee('Expired Member 16');
        $expiredPage2->assertDontSee('Expired Member 1</td>', false);

        // Pencarian pada kategori Kedaluwarsa
        $searchRes = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expired&search=4117');
        $searchRes->assertOk();
        $searchRes->assertSee('Expired Member 17');
        $searchRes->assertDontSee('Expired Member 16');

        $this->travelBack();
    }

    public function test_admin_analytics_expiring_list_is_sorted_by_least_days_remaining_before_pagination(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 10:35:00'));
        \Illuminate\Support\Facades\Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));

        $admin = Admin::create([
            'name' => 'Admin Expiring Sort',
            'email' => 'adminsort_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        // Buat 17 member segera berakhir dengan urutan acak (3, 1, 2, 0 hari) agar teruji lintas halaman pagination
        for ($i = 1; $i <= 14; $i++) {
            Member::create([
                'member_code' => (string) (5000 + $i),
                'full_name' => 'Tiga Hari ' . $i,
                'phone' => '08120000' . (5000 + $i),
                'password' => Hash::make('secret1234'),
                'plan_id' => $plan->id,
                'category' => 'general',
                'end_date' => '2026-12-13', // 3 hari
                'status' => 'expiring',
                'payment_status' => 'paid',
            ]);
        }

        Member::create([
            'member_code' => '5102',
            'full_name' => 'Dua Hari Budi',
            'phone' => '081200005102',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-12', // 2 hari
            'status' => 'expiring',
            'payment_status' => 'paid',
        ]);

        Member::create([
            'member_code' => '5101',
            'full_name' => 'Satu Hari Ani',
            'phone' => '081200005101',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-11', // 1 hari
            'status' => 'expiring',
            'payment_status' => 'paid',
        ]);

        Member::create([
            'member_code' => '5100',
            'full_name' => 'Nol Hari Citra',
            'phone' => '081200005100',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-10', // 0 hari
            'status' => 'expiring',
            'payment_status' => 'paid',
        ]);

        $page1 = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expiring');
        $page1->assertOk();
        $page1->assertSeeInOrder([
            'Nol Hari Citra',
            'Satu Hari Ani',
            'Dua Hari Budi',
            'Tiga Hari 1',
        ]);

        $page2 = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expiring&page=2');
        $page2->assertOk();
        $page2->assertSee('Tiga Hari 13');
        $page2->assertSee('Tiga Hari 14');

        // Filter tepat 3 hari akan expired
        $only3Days = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expiring&expiring_days=3');
        $only3Days->assertOk();
        $only3Days->assertSee('3 Hari Akan Expired');
        $only3Days->assertSee('Tiga Hari 1');
        $only3Days->assertDontSee('Nol Hari Citra');
        $only3Days->assertDontSee('Satu Hari Ani');
        $only3Days->assertDontSee('Dua Hari Budi');

        // Tombol & modal Kirim Reminder WhatsApp tampil pada daftar Segera Berakhir
        $only3Days->assertSee('data-open-wa-modal', false);
        $only3Days->assertSee('data-member-phone="081200005001"', false);
        $only3Days->assertSee('masa keanggotaan Prime Fitness Studio Anda akan berakhir', false);
        $only3Days->assertSee('id="waReminderModal"', false);
        $only3Days->assertSee('Batal');

        // Tidak tampil di tombol baris untuk kategori Aktif / Total
        $activeOnly = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=active');
        $activeOnly->assertOk();
        $activeOnly->assertDontSee('class="wa-reminder-btn"', false);

        $this->travelBack();
    }

    public function test_admin_analytics_expired_list_sorts_newest_first_and_filters_5_and_20_days(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 10:45:00'));
        \Illuminate\Support\Facades\Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));

        $admin = Admin::create([
            'name' => 'Admin Expired Sort',
            'email' => 'adminexpired_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        Member::create([
            'member_code' => '6001',
            'full_name' => 'Expired Lama Banget',
            'phone' => '081200006001',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-11-10', // 30 hari
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);

        Member::create([
            'member_code' => '6002',
            'full_name' => 'Expired Dua Puluh Hari',
            'phone' => '081200006002',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-11-20', // tepat 20 hari
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);

        Member::create([
            'member_code' => '6003',
            'full_name' => 'Expired Lima Hari',
            'phone' => '081200006003',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-05', // tepat 5 hari
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);

        // Daftar Expired terurut dari paling baru expired -> paling lama
        $allExpired = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expired');
        $allExpired->assertOk();
        $allExpired->assertSee('Daftar Member Expired');
        $allExpired->assertDontSee('Daftar Member Kedaluwarsa');
        $allExpired->assertSee('Expired 5 Hari');
        $allExpired->assertSee('Expired 20 Hari');
        $allExpired->assertSee('data-open-wa-modal', false);
        $allExpired->assertSee('data-member-phone="081200006003"', false);
        $allExpired->assertSee('membership Prime Fitness Studio Anda sudah berakhir sejak 5 hari yang lalu', false);
        $allExpired->assertSeeInOrder([
            'Expired Lima Hari',
            'Expired Dua Puluh Hari',
            'Expired Lama Banget',
        ]);

        // Filter tepat 5 hari
        $day5 = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expired&expired_days=5');
        $day5->assertOk();
        $day5->assertSee('Expired Lima Hari');
        $day5->assertDontSee('Expired Dua Puluh Hari');
        $day5->assertDontSee('Expired Lama Banget');

        // Filter tepat 20 hari
        $day20 = $this->actingAs($admin, 'admin')->get('/admin/analytics?category=expired&expired_days=20');
        $day20->assertOk();
        $day20->assertSee('Expired Dua Puluh Hari');
        $day20->assertDontSee('Expired Lima Hari');
        $day20->assertDontSee('Expired Lama Banget');

        $this->travelBack();
    }

    public function test_admin_analytics_send_reminder_requires_admin_and_sends_via_fonnte_api(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 11:15:00'));
        config(['services.fonnte.token' => 'test-fonnte-token-xyz']);

        // Guest / non-admin ditolak
        $this->post('/admin/analytics/send-reminder', [
            'member_id' => 1,
            'message' => 'Halo',
        ])->assertRedirect(route('login'));

        $admin = Admin::create([
            'name' => 'Admin Fonnte',
            'email' => 'adminfonnte_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();
        $expiringMember = Member::create([
            'member_code' => '7001',
            'full_name' => 'Syarif',
            'phone' => '081234567890',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-12', // 2 hari (Segera Berakhir)
            'status' => 'expiring',
            'payment_status' => 'paid',
        ]);

        $activeMember = Member::create([
            'member_code' => '7002',
            'full_name' => 'Member Masih Lama',
            'phone' => '081299998888',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-25', // > 3 hari
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::sequence()
                ->push(['status' => true, 'detail' => 'success! message in queue'], 200)
                ->push(['status' => false, 'reason' => 'target tidak valid'], 200),
        ]);

        // 1. Kirim sukses (bahkan jika request mencoba menyisipkan phone palsu, backend tetap pakai nomor DB)
        $successRes = $this->actingAs($admin, 'admin')
            ->from('/admin/analytics?category=expiring')
            ->post('/admin/analytics/send-reminder', [
                'member_id' => $expiringMember->id,
                'phone'     => '089999999999',
                'message'   => 'Halo Syarif, pesan edit custom!',
            ]);

        $successRes->assertRedirect('/admin/analytics?category=expiring');
        $successRes->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'test-fonnte-token-xyz')
                && $request['target'] === '081234567890'
                && $request['message'] === 'Halo Syarif, pesan edit custom!'
                && $request['countryCode'] === '62';
        });

        // 2. Respons gagal dari Fonnte -> session error
        $failRes = $this->actingAs($admin, 'admin')
            ->from('/admin/analytics?category=expiring')
            ->post('/admin/analytics/send-reminder', [
                'member_id' => $expiringMember->id,
                'message'   => 'Coba gagal',
            ]);

        $failRes->assertRedirect('/admin/analytics?category=expiring');
        $failRes->assertSessionHas('error');

        // 3. Member aktif (> 3 hari) ditolak
        $activeReject = $this->actingAs($admin, 'admin')
            ->from('/admin/analytics')
            ->post('/admin/analytics/send-reminder', [
                'member_id' => $activeMember->id,
                'message'   => 'Tidak boleh dikirim',
            ]);
        $activeReject->assertSessionHas('error');

        // 4. Validasi pesan kosong
        $this->actingAs($admin, 'admin')
            ->post('/admin/analytics/send-reminder', [
                'member_id' => $expiringMember->id,
                'message'   => '',
            ])->assertSessionHasErrors('message');

        $this->travelBack();
    }

    public function test_admin_payment_create_uses_searchable_member_input_instead_of_dropdown(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Payment',
            'email' => 'adminpay_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => '8001',
            'full_name' => 'Siti Pembayaran',
            'phone' => '081200008001',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);

        $res = $this->actingAs($admin, 'admin')->get('/admin/payments/create');
        $res->assertOk();
        $res->assertSee('id="paymentMemberSearch"', false);
        $res->assertSee('Ketik nama atau nomor member...', false);
        $res->assertDontSee('<select name="member_id"', false);
        $res->assertSee('Siti Pembayaran');
        $res->assertSee('8001');
    }

    public function test_admin_dashboard_and_analytics_produce_identical_active_and_expired_counts(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 15:25:00'));
        \Illuminate\Support\Facades\Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));

        $admin = Admin::create([
            'name' => 'Admin Consistency',
            'email' => 'admincons_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        $cases = [
            ['code' => '9101', 'end_date' => '2026-12-20', 'status' => 'active'],   // +10 hari (Aktif)
            ['code' => '9102', 'end_date' => '2026-12-15', 'status' => 'expiring'], // +5 hari (Aktif & Hampir Berakhir 0-7)
            ['code' => '9103', 'end_date' => '2026-12-12', 'status' => 'expiring'], // +2 hari (Aktif, Hampir Berakhir 0-7, Segera Berakhir 0-3)
            ['code' => '9104', 'end_date' => '2026-12-10', 'status' => 'expired'],  // 0 hari (hari ini -> Aktif, meski kolom status lama 'expired')
            ['code' => '9105', 'end_date' => '2026-12-09', 'status' => 'expired'],  // -1 hari (Expired)
            ['code' => '9106', 'end_date' => null,         'status' => 'pending'],  // belum lengkap (dipisahkan)
        ];

        foreach ($cases as $c) {
            Member::create([
                'member_code' => $c['code'],
                'full_name' => 'Konsisten ' . $c['code'],
                'phone' => '08120000' . $c['code'],
                'password' => Hash::make('secret1234'),
                'plan_id' => $plan->id,
                'category' => 'general',
                'end_date' => $c['end_date'],
                'status' => $c['status'],
                'payment_status' => 'paid',
            ]);
        }

        $dash = $this->actingAs($admin, 'admin')->get('/admin/dashboard');
        $dash->assertOk();
        $dashStats = $dash->viewData('stats');

        $analytics = $this->actingAs($admin, 'admin')->get('/admin/analytics');
        $analytics->assertOk();

        // Member Aktif & Expired harus identik di kedua halaman (4 aktif, 1 expired, 1 belum lengkap)
        $this->assertSame(4, $dashStats['total_active']);
        $this->assertSame(1, $dashStats['expired']);
        $this->assertSame(3, $dashStats['expiring']); // 0-7 hari (+5, +2, 0)
        $this->assertSame(1, $dashStats['incomplete']);

        $this->assertSame($dashStats['total_active'], $analytics->viewData('activeCount'));
        $this->assertSame($dashStats['expired'], $analytics->viewData('expiredCount'));
        $this->assertSame(2, $analytics->viewData('expiringSoonCount')); // 0-3 hari (+2, 0)
        $this->assertSame(1, $analytics->viewData('incompleteCount'));

        $this->travelBack();
    }

    public function test_member_qr_code_is_unique_tamper_proof_and_integrates_with_admin_checkin(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 17:20:00'));

        $admin = Admin::create([
            'name' => 'Admin QR Checkin',
            'email' => 'adminqr_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        $activeMember = Member::create([
            'member_code' => '9201',
            'full_name' => 'QR Aktif',
            'phone' => '081200009201',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-20',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $expiredMember = Member::create([
            'member_code' => '9202',
            'full_name' => 'Cahaya Putri',
            'phone' => '081200009202',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-05',
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);

        $pendingMember = Member::create([
            'member_code' => '9203',
            'full_name' => 'Member Baru Pending',
            'phone' => '081200009203',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => null,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        // 1. Token unik tersimpan di DB & payload berbeda tiap member
        $this->assertNotEmpty($activeMember->qr_token);
        $this->assertNotEmpty($expiredMember->qr_token);
        $this->assertNotSame($activeMember->qr_token, $expiredMember->qr_token);
        $this->assertNotSame($activeMember->qr_payload, $expiredMember->qr_payload);

        // 2. Halaman Profil menampilkan QR Code menggantikan tombol Edit Profile & Lihat Paket di hero
        $profileRes = $this->actingAs($activeMember, 'member')->get('/profile');
        $profileRes->assertOk();
        $profileRes->assertSee('id="memberQrBox"', false);
        $profileRes->assertSee($activeMember->qr_payload, false);
        $profileRes->assertSee('QR CHECK-IN');
        $profileRes->assertDontSee('Lihat Paket');

        // 3. Scan QR member aktif di halaman Check-in -> allowed
        $okScan = $this->actingAs($admin, 'admin')
            ->from('/admin/check-ins')
            ->post('/admin/check-ins', [
                'member_code' => $activeMember->qr_payload,
            ]);
        $okScan->assertRedirect('/admin/check-ins');
        $okScan->assertSessionHas('success');
        $this->assertDatabaseHas('check_ins', [
            'member_id'     => $activeMember->id,
            'access_status' => 'allowed',
            'notes'         => 'QR Scan',
        ]);

        // 4. Scan QR member expired -> popup AKSES DITOLAK (MASA AKTIF HABIS), TIDAK masuk DB & riwayat
        $expiredScan = $this->actingAs($admin, 'admin')
            ->followingRedirects()
            ->from('/admin/check-ins')
            ->post('/admin/check-ins', [
                'member_code' => $expiredMember->qr_payload,
            ]);
        $expiredScan->assertOk();
        $expiredScan->assertSee('id="checkinDeniedModal"', false);
        $expiredScan->assertSee('AKSES DITOLAK');
        $expiredScan->assertSee('MASA AKTIF HABIS');
        $expiredScan->assertSee('Cahaya Putri');
        $expiredScan->assertSee('9202');
        $expiredScan->assertSee('TUTUP');
        $expiredScan->assertDontSee('Hubungi Admin');
        $this->assertDatabaseMissing('check_ins', [
            'member_id' => $expiredMember->id,
        ]);

        // 4b. Scan QR member belum berlangganan (pending) -> popup AKSES DITOLAK (BELUM BERLANGGANAN), TIDAK masuk DB
        $pendingScan = $this->actingAs($admin, 'admin')
            ->followingRedirects()
            ->from('/admin/check-ins')
            ->post('/admin/check-ins', [
                'member_code' => $pendingMember->qr_payload,
            ]);
        $pendingScan->assertOk();
        $pendingScan->assertSee('id="checkinDeniedModal"', false);
        $pendingScan->assertSee('AKSES DITOLAK');
        $pendingScan->assertSee('BELUM BERLANGGANAN');
        $pendingScan->assertSee('Member Baru Pending');
        $pendingScan->assertSee('9203');
        $pendingScan->assertSee('TUTUP');
        $pendingScan->assertDontSee('Hubungi Admin');
        $this->assertDatabaseMissing('check_ins', [
            'member_id' => $pendingMember->id,
        ]);

        // 4c. Riwayat Check-in Terbaru di profil: member aktif punya riwayat BERHASIL, member expired/pending tetap kosong
        $activeProfile = $this->actingAs($activeMember->fresh(), 'member')->get('/profile');
        $activeProfile->assertOk();
        $activeProfile->assertSee('QR Scan');
        $activeProfile->assertSee('BERHASIL');
        $activeProfile->assertSee('10 Dec 2026');

        $expiredProfile = $this->actingAs($expiredMember->fresh(), 'member')->get('/profile');
        $expiredProfile->assertOk();
        $expiredProfile->assertSee('Belum ada riwayat check-in');
        $expiredProfile->assertDontSee('DITOLAK');

        // 5. QR dipalsukan -> ditolak & tidak mencatat check-in
        $beforeCount = \App\Models\CheckIn::count();
        $forged = 'PFM1.' . $activeMember->qr_token . '.0000000000000000';
        $forgedScan = $this->actingAs($admin, 'admin')
            ->from('/admin/check-ins')
            ->post('/admin/check-ins', [
                'member_code' => $forged,
            ]);
        $forgedScan->assertRedirect('/admin/check-ins');
        $forgedScan->assertSessionHas('error');
        $this->assertSame($beforeCount, \App\Models\CheckIn::count());

        // 6. Halaman Pengingat (/admin/reminders) sudah dihapus
        $this->actingAs($admin, 'admin')->get('/admin/reminders')->assertStatus(404);

        $this->travelBack();
    }

    public function test_member_payment_nav_is_placed_between_beranda_and_profil(): void
    {
        Http::fake([
            '*/options' => Http::response([], 200),
            '*/recommend' => Http::response(['count' => 0, 'recommendations' => []], 200),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => '9301',
            'full_name' => 'Rafi Pembayaran',
            'email' => 'rafipay_' . uniqid() . '@example.com',
            'phone' => '081200009301',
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
            'email' => 'adminqris_' . uniqid() . '@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $plan = MembershipPlan::orderBy('duration_months')->first();
        $secondPlan = MembershipPlan::orderByDesc('duration_months')->first();

        $member = Member::create([
            'member_code' => '9302',
            'full_name' => 'Andi QRIS',
            'email' => 'andiqris_' . uniqid() . '@example.com',
            'phone' => '081200009302',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'student',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        // 1. Halaman pembayaran menampilkan opsi Tunai, QRIS dengan gambar & tombol download, dan TIDAK ada Choose File di halaman member
        $page = $this->actingAs($member, 'member')->get('/pembayaran');
        $page->assertOk();
        $page->assertSee('PROSES');
        $page->assertSee('PEMBAYARAN');
        $page->assertSeeInOrder(['Tunai', 'QRIS']);
        $page->assertSee('id="qrisImageBox"', false);
        $page->assertSee('images/qris-prime-fitness.jpg', false);
        $page->assertSee('Download QR Code');
        $page->assertDontSee('type="file"', false);

        // 2. Member membuat tagihan pembayaran QRIS -> tersimpan ke tabel payments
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

        // 3. Admin mengunggah foto bukti pembayaran -> terhubung ke riwayat pembayaran admin & member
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
            'member_code' => '9303',
            'full_name' => 'Pemilik Tagihan',
            'email' => 'owner9303_' . uniqid() . '@example.com',
            'phone' => '081200009303',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $other = Member::create([
            'member_code' => '9304',
            'full_name' => 'Member Lain',
            'email' => 'other9304_' . uniqid() . '@example.com',
            'phone' => '081200009304',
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

    public function test_member_dashboard_membership_button_reflects_sheets_member_status(): void
    {
        Http::fake([
            '*/options' => Http::response([], 200),
            '*/recommend' => Http::response(['count' => 0, 'recommendations' => []], 200),
        ]);

        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => '9401',
            'full_name' => 'Cek Tombol Dashboard',
            'email' => 'btn9401_' . uniqid() . '@example.com',
            'phone' => '081200009401',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'pending',
            'payment_status' => 'paid', // meski payment_status paid, status pending dari Sheets tetap MULAI MEMBERSHIP
        ]);

        // Meski ada riwayat pembayaran pending/paid, penentu tombol adalah status member hasil sinkronisasi Sheets
        \App\Models\Payment::create([
            'reference' => \App\Models\Payment::generateReference(),
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'amount' => $plan->general_price,
            'status' => 'pending',
            'method' => 'qris',
            'period_start' => today(),
            'period_end' => today()->addMonths($plan->duration_months),
        ]);

        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');
        $this->partialMock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('getMembers')
                ->once()
                ->andReturn([
                    'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                    'sheet' => 'DAFTAR',
                    'members' => [[
                        'sheet_row' => 4,
                        'nama' => 'Cek Tombol Dashboard',
                        'no_member' => '9401',
                        'tanggal_aktif' => '',
                        'keterangan' => 'Pending',
                        'masa_aktif' => '0',
                        'no_telephone' => '081200009401',
                    ]],
                ]);
        });

        // 1. Status pending dari Google Sheets -> MULAI MEMBERSHIP
        $res1 = $this->actingAs($member, 'member')->get('/dashboard');
        $res1->assertOk();
        $res1->assertSee('MULAI MEMBERSHIP');
        $res1->assertDontSee('SELESAIKAN PEMBAYARAN');
        $res1->assertSee(route('member.payments'), false);

        // 2. Status aktif hasil sinkronisasi Google Sheets -> PERPANJANG MEMBERSHIP
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');
        $this->partialMock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('getMembers')
                ->once()
                ->andReturn([
                    'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                    'sheet' => 'DAFTAR',
                    'members' => [[
                        'sheet_row' => 4,
                        'nama' => 'Cek Tombol Dashboard',
                        'no_member' => '9401',
                        'tanggal_aktif' => now()->addDays(20)->format('d/m/Y'),
                        'keterangan' => 'Aktif',
                        'masa_aktif' => '20',
                        'no_telephone' => '081200009401',
                    ]],
                ]);
        });

        $res2 = $this->actingAs($member->fresh(), 'member')->get('/dashboard');
        $res2->assertOk();
        $res2->assertSee('PERPANJANG MEMBERSHIP');

        // 3. Status expired 30 hari hasil sinkronisasi Google Sheets -> PERPANJANG MEMBERSHIP
        $this->travelTo(\Carbon\Carbon::parse('2026-12-11 21:00:00'));
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');
        $this->partialMock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('getMembers')
                ->once()
                ->andReturn([
                    'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                    'sheet' => 'DAFTAR',
                    'members' => [[
                        'sheet_row' => 4,
                        'nama' => 'Cek Tombol Dashboard',
                        'no_member' => '9401',
                        'tanggal_aktif' => '11/11/2026', // tepat 30 hari sebelum 11/12/2026
                        'keterangan' => 'Expired',
                        'masa_aktif' => '-30',
                        'no_telephone' => '081200009401',
                    ]],
                ]);
        });

        $res3 = $this->actingAs($member->fresh(), 'member')->get('/dashboard');
        $res3->assertOk();
        $res3->assertSee('PERPANJANG MEMBERSHIP');

        // 4. Status expired 31 hari (> 30 hari) hasil sinkronisasi Google Sheets -> MULAI MEMBERSHIP
        \Illuminate\Support\Facades\Cache::forget('google_sheets_members_synced_recently');
        $this->partialMock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('getMembers')
                ->once()
                ->andReturn([
                    'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                    'sheet' => 'DAFTAR',
                    'members' => [[
                        'sheet_row' => 4,
                        'nama' => 'Cek Tombol Dashboard',
                        'no_member' => '9401',
                        'tanggal_aktif' => '10/11/2026', // tepat 31 hari sebelum 11/12/2026
                        'keterangan' => 'Expired',
                        'masa_aktif' => '-31',
                        'no_telephone' => '081200009401',
                    ]],
                ]);
        });

        $res4 = $this->actingAs($member->fresh(), 'member')->get('/dashboard');
        $res4->assertOk();
        $res4->assertSee('MULAI MEMBERSHIP');
        $this->travelBack();
    }

    public function test_registration_fee_applies_once_only_to_new_website_members(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Reg Fee',
            'email' => 'adminregfee_' . uniqid() . '@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $plan = MembershipPlan::orderBy('duration_months')->first();

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember')->zeroOrMoreTimes();
        });

        // 1. Member baru daftar lewat website -> requires_registration_fee = true
        $email = 'regfee_' . uniqid() . '@example.com';
        $this->post('/register', [
            'full_name' => 'Member Baru Website',
            'birth_date' => '2000-03-15',
            'address' => 'Jl. Anggrek No. 5',
            'email' => $email,
            'phone' => '081234560001',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_id' => $plan->id,
            'category' => 'general',
            'consent' => '1',
        ])->assertRedirect(route('member.dashboard'));

        $webMember = Member::where('email', $email)->firstOrFail();
        $this->assertTrue($webMember->requires_registration_fee);
        $this->assertNull($webMember->registration_fee_paid_at);

        // Halaman pembayaran menampilkan rincian biaya pendaftaran Rp 25.000
        $payPage = $this->actingAs($webMember, 'member')->get('/pembayaran');
        $payPage->assertOk();
        $payPage->assertSee('Biaya Pendaftaran (1×)');
        $payPage->assertSee('Rp 25.000');

        // Buat tagihan pertama -> amount = harga paket + 25.000
        $this->actingAs($webMember, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'method'  => 'qris',
        ])->assertRedirect('/pembayaran');

        $firstPayment = \App\Models\Payment::where('member_id', $webMember->id)->firstOrFail();
        $this->assertSame($plan->general_price, $firstPayment->package_amount);
        $this->assertSame(25000, $firstPayment->registration_fee);
        $this->assertSame($plan->general_price + 25000, $firstPayment->amount);

        // 2. Jika pembayaran pertama dibatalkan, biaya pendaftaran TETAP dikenakan pada percobaan berikutnya
        $this->actingAs($webMember, 'member')->post("/pembayaran/{$firstPayment->id}/cancel")
            ->assertRedirect('/pembayaran');
        $this->assertNull($webMember->fresh()->registration_fee_paid_at);

        $this->actingAs($webMember->fresh(), 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'method'  => 'cash',
        ])->assertRedirect('/pembayaran');

        $secondPayment = \App\Models\Payment::where('member_id', $webMember->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $this->assertSame(25000, $secondPayment->registration_fee);
        $this->assertSame($plan->general_price + 25000, $secondPayment->amount);

        // Rincian biaya tampil di halaman admin payments
        $adminPayRes = $this->actingAs($admin, 'admin')->get('/admin/payments');
        $adminPayRes->assertOk();
        $adminPayRes->assertSee('Daftar Rp 25.000');

        // 3. Admin konfirmasi lunas -> registration_fee_paid_at tersimpan permanen
        $this->actingAs($admin, 'admin')->patch("/admin/payments/{$secondPayment->id}/approve")
            ->assertSessionHas('success');

        $webMember->refresh();
        $this->assertNotNull($webMember->registration_fee_paid_at);
        $this->assertFalse($webMember->requires_registration_fee);
        $this->assertFalse($webMember->shouldPayRegistrationFee());

        // 4. Perpanjangan (dan bahkan saat nanti Expired > 30 hari) TIDAK dikenakan biaya pendaftaran lagi
        $webMember->update(['status' => 'expired', 'end_date' => today()->subDays(35)]);
        $this->actingAs($webMember->fresh(), 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'method'  => 'qris',
        ])->assertRedirect('/pembayaran');

        $renewalPayment = \App\Models\Payment::where('member_id', $webMember->id)
            ->where('status', 'pending')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(0, $renewalPayment->registration_fee);
        $this->assertSame($plan->general_price, $renewalPayment->amount);

        // 5. Member lama hasil impor Google Sheets tidak dikenakan biaya pendaftaran
        $sheetsMock = \Mockery::mock(\App\Services\GoogleSheetsService::class)->makePartial();
        $sheetsMock->shouldReceive('getMembers')
            ->once()
            ->andReturn([
                'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                'sheet' => 'DAFTAR',
                'members' => [[
                    'sheet_row' => 4,
                    'nama' => 'Member Impor Sheets',
                    'no_member' => '9501',
                    'tanggal_aktif' => today()->subDays(10)->format('d/m/Y'),
                    'keterangan' => 'Expired',
                    'masa_aktif' => '-10',
                    'no_telephone' => '081200009501',
                ]],
            ]);
        $this->app->instance(\App\Services\GoogleSheetsService::class, $sheetsMock);
        app(\App\Services\GoogleSheetsService::class)->syncFromSheets();

        $importedMember = Member::where('member_code', '9501')->firstOrFail();
        $this->assertFalse($importedMember->shouldPayRegistrationFee());

        $this->actingAs($importedMember, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'method'  => 'cash',
        ])->assertRedirect('/pembayaran');

        $importedPayment = \App\Models\Payment::where('member_id', $importedMember->id)->firstOrFail();
        $this->assertSame(0, $importedPayment->registration_fee);
        $this->assertSame($plan->general_price, $importedPayment->amount);
    }

    public function test_google_sheets_acts_as_master_data_archiving_missing_members_without_deleting_history(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-11 10:15:00'));

        $admin = Admin::create([
            'name' => 'Admin Master Sync',
            'email' => 'adminmaster_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();

        // Member 100: ada di DB dan ada di Sheets dengan data berbeda (konflik -> Sheets harus menang)
        $conflictMember = Member::create([
            'member_code' => '100',
            'full_name' => 'Nama Lama Website',
            'email' => 'm100_' . uniqid() . '@example.com',
            'phone' => '0811111111',
            'password' => Hash::make('keepMyPassword123'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-11-01',
            'status' => 'expired',
            'payment_status' => 'unpaid',
        ]);
        $originalPassword100 = $conflictMember->password;
        $originalQr100 = $conflictMember->qr_token;

        // Member 102: ada di DB lengkap dengan Payment & CheckIn, tapi sudah dihapus dari Sheets -> harus diarsipkan
        $removedMember = Member::create([
            'member_code' => '102',
            'full_name' => 'Member Dihapus Dari Sheets',
            'email' => 'm102_' . uniqid() . '@example.com',
            'phone' => '0822222222',
            'password' => Hash::make('keepArchivedPass123'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => '2026-12-25',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);
        $originalPassword102 = $removedMember->password;
        $originalQr102 = $removedMember->qr_token;

        $payment102 = \App\Models\Payment::create([
            'reference' => \App\Models\Payment::generateReference(),
            'member_id' => $removedMember->id,
            'plan_id' => $plan->id,
            'amount' => $plan->general_price,
            'status' => 'paid',
            'method' => 'cash',
            'paid_at' => today(),
            'period_start' => today()->subDays(5),
            'period_end' => today()->addDays(25),
        ]);

        $checkIn102 = \App\Models\CheckIn::create([
            'member_id' => $removedMember->id,
            'checked_in_at' => now(),
            'access_status' => 'allowed',
            'notes' => 'QR Scan',
        ]);

        // Partial mock getMembers() agar syncFromSheets() asli berjalan penuh
        $mock = \Mockery::mock(\App\Services\GoogleSheetsService::class)->makePartial();
        $mock->shouldReceive('getMembers')
            ->once()
            ->andReturn([
                'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                'sheet' => 'DAFTAR',
                'members' => [
                    [
                        'sheet_row' => 4,
                        'nama' => 'NAMA BARU SHEETS',
                        'no_member' => '100',
                        'tanggal_aktif' => '25/12/2026',
                        'keterangan' => 'Aktif',
                        'masa_aktif' => '14',
                        'no_telephone' => '0899999999',
                    ],
                    [
                        'sheet_row' => 5,
                        'nama' => 'MEMBER BARU DARI SHEETS',
                        'no_member' => '101',
                        'tanggal_aktif' => '20/12/2026',
                        'keterangan' => 'Aktif',
                        'masa_aktif' => '9',
                        'no_telephone' => '0877777777',
                    ],
                ],
            ]);
        $this->app->instance(\App\Services\GoogleSheetsService::class, $mock);

        // Klik tombol Sinkronkan Sheets
        $syncRes = $this->actingAs($admin, 'admin')->post('/admin/members/sync');
        $syncRes->assertRedirect(route('admin.members.index'));
        $syncRes->assertSessionHas('success');

        // 1. Konflik dimenangkan Spreadsheet, tapi password & QR tidak berubah
        $conflictFresh = Member::withArchived()->find($conflictMember->id);
        $this->assertSame('NAMA BARU SHEETS', $conflictFresh->full_name);
        $this->assertSame('0899999999', $conflictFresh->phone);
        $this->assertSame('2026-12-25', $conflictFresh->end_date->toDateString());
        $this->assertSame('active', $conflictFresh->status);
        $this->assertSame('paid', $conflictFresh->payment_status);
        $this->assertNull($conflictFresh->archived_at);
        $this->assertSame($originalPassword100, $conflictFresh->password);
        $this->assertSame($originalQr100, $conflictFresh->qr_token);

        // 2. Data baru dari Spreadsheet masuk ke MySQL
        $this->assertDatabaseHas('members', [
            'member_code' => '101',
            'full_name' => 'MEMBER BARU DARI SHEETS',
            'archived_at' => null,
        ]);

        // 3. Member 102 diarsipkan (tidak tampil di website), namun row DB, password, QR, payment, & check-in TIDAK dihapus permanen
        $archivedFresh = Member::withArchived()->find($removedMember->id);
        $this->assertNotNull($archivedFresh);
        $this->assertNotNull($archivedFresh->archived_at);
        $this->assertSame($originalPassword102, $archivedFresh->password);
        $this->assertSame($originalQr102, $archivedFresh->qr_token);
        $this->assertDatabaseHas('payments', ['id' => $payment102->id]);
        $this->assertDatabaseHas('check_ins', ['id' => $checkIn102->id]);

        // Tidak muncul di query default maupun halaman website
        $this->assertNull(Member::where('member_code', '102')->first());

        $membersPage = $this->actingAs($admin, 'admin')->get('/admin/members');
        $membersPage->assertOk();
        $membersPage->assertSee('NAMA BARU SHEETS');
        $membersPage->assertSee('MEMBER BARU DARI SHEETS');
        $membersPage->assertDontSee('Member Dihapus Dari Sheets');

        $analyticsPage = $this->actingAs($admin, 'admin')->get('/admin/analytics');
        $analyticsPage->assertOk();
        $analyticsPage->assertViewHas('totalMembers', 2);

        $paymentsPage = $this->actingAs($admin, 'admin')->get('/admin/payments');
        $paymentsPage->assertOk();
        $paymentsPage->assertDontSee('Member Dihapus Dari Sheets');

        $this->travelBack();
    }

    public function test_google_sheets_sync_aborts_without_modifying_data_when_sheets_unreachable(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Sync Fail',
            'email' => 'adminsyncfail_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();
        $existing = Member::create([
            'member_code' => '105',
            'full_name' => 'Member Tetap Aman',
            'phone' => '081200000105',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'end_date' => today()->addDays(15)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->partialMock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('getMembers')
                ->once()
                ->andThrow(new \RuntimeException('Google Sheets API down'));
        });

        $failRes = $this->actingAs($admin, 'admin')->post('/admin/members/sync');
        $failRes->assertRedirect(route('admin.members.index'));
        $failRes->assertSessionHas('error');

        // Member tidak berubah dan tidak terarsip
        $fresh = Member::withArchived()->find($existing->id);
        $this->assertNull($fresh->archived_at);
        $this->assertSame('Member Tetap Aman', $fresh->full_name);
    }

    public function test_admin_adding_member_via_website_pushes_to_google_sheets(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Add Push',
            'email' => 'adminpush_' . uniqid() . '@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $plan = MembershipPlan::first();
        Member::create([
            'member_code' => '110',
            'full_name' => 'Existing 110',
            'phone' => '081200000110',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember')
                ->once()
                ->with(\Mockery::on(fn ($m) => $m->full_name === 'Member Tambah Admin' && $m->member_code === '111'));
        });

        $storeRes = $this->actingAs($admin, 'admin')->post('/admin/members', [
            'full_name' => 'Member Tambah Admin',
            'phone' => '081355556666',
            'category' => 'general',
            'plan_id' => $plan->id,
            'start_date' => today()->toDateString(),
            'payment_status' => 'paid',
        ]);
        $storeRes->assertSessionHas('success');
    }

    public function test_existing_member_from_sheets_can_activate_account_with_gmail_otp_and_login(): void
    {
        $capturedOtp = null;
        $capturedToEmail = null;
        $this->mock(\App\Services\GmailApiService::class, function ($mock) use (&$capturedOtp, &$capturedToEmail) {
            $mock->shouldReceive('sendOtpEmail')
                ->once()
                ->andReturnUsing(function ($member, $toEmail, $otp, $minutes) use (&$capturedOtp, &$capturedToEmail) {
                    $capturedOtp = $otp;
                    $capturedToEmail = $toEmail;
                });
        });

        $plan = MembershipPlan::first();
        $endDate = today()->addDays(15)->toDateString();

        $oldMember = Member::create([
            'member_code' => '1345',
            'full_name' => 'Member Lama Sheets',
            'email' => null,
            'phone' => '0812-3456-7890',
            'password' => Hash::make('temp-sheets-pass-1345'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
            'requires_registration_fee' => false,
            'start_date' => today()->subDays(15)->toDateString(),
            'end_date' => $endDate,
            'qr_token' => 'existing-qr-token-1345',
        ]);

        \App\Models\Payment::create([
            'member_id' => $oldMember->id,
            'plan_id' => $plan->id,
            'reference' => 'PAY-OLD-1345',
            'amount' => $plan->general_price,
            'registration_fee' => 0,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now()->subDays(15),
            'period_start' => today()->subDays(15)->toDateString(),
            'period_end' => $endDate,
        ]);

        \App\Models\CheckIn::create([
            'member_id' => $oldMember->id,
            'checked_in_at' => now()->subDays(2),
            'access_granted' => true,
            'notes' => 'QR Check-in lama',
        ]);

        $this->get('/aktivasi')
            ->assertOk()
            ->assertSee('AKTIVASI AKUN');

        // Phone normalization test: +6281234567890 matches 0812-3456-7890
        $sendRes = $this->post('/aktivasi/kirim-otp', [
            'member_code' => '1345',
            'phone' => '+6281234567890',
            'email' => 'MemberLama1345@GMAIL.COM',
        ]);
        $sendRes->assertRedirect('/aktivasi');
        $sendRes->assertSessionHas('success');

        $this->assertSame('memberlama1345@gmail.com', $capturedToEmail);
        $this->assertNotNull($capturedOtp);
        $this->assertSame(6, strlen($capturedOtp));

        $otpRecord = \App\Models\MemberActivationOtp::where('member_id', $oldMember->id)->firstOrFail();
        $this->assertNotSame($capturedOtp, $otpRecord->otp_hash);
        $this->assertTrue(Hash::check($capturedOtp, $otpRecord->otp_hash));

        // Verify OTP
        $verifyRes = $this->post('/aktivasi/verifikasi-otp', [
            'otp' => $capturedOtp,
        ]);
        $verifyRes->assertRedirect('/aktivasi');
        $verifyRes->assertSessionHas('success');

        // Set password
        $passRes = $this->post('/aktivasi/buat-password', [
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ]);
        $passRes->assertRedirect('/login');
        $passRes->assertSessionHas('success');

        // Ensure no duplicate member created and existing attributes/relations are untouched
        $this->assertSame(1, Member::where('member_code', '1345')->count());

        $oldMember->refresh();
        $this->assertSame('memberlama1345@gmail.com', $oldMember->email);
        $this->assertTrue(Hash::check('PasswordBaru123', $oldMember->password));
        $this->assertSame('active', $oldMember->status);
        $this->assertSame($endDate, $oldMember->end_date->toDateString());
        $this->assertFalse((bool) $oldMember->requires_registration_fee);
        $this->assertSame('existing-qr-token-1345', $oldMember->qr_token);
        $this->assertSame(1, \App\Models\Payment::where('member_id', $oldMember->id)->count());
        $this->assertSame(1, \App\Models\CheckIn::where('member_id', $oldMember->id)->count());

        // Login with activated Gmail and password
        $loginRes = $this->post('/login', [
            'email' => 'memberlama1345@gmail.com',
            'password' => 'PasswordBaru123',
        ]);
        $loginRes->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($oldMember, 'member');
    }

    public function test_member_activation_security_limits_expiry_attempts_resend_and_uniqueness(): void
    {
        $sentOtps = [];
        $this->mock(\App\Services\GmailApiService::class, function ($mock) use (&$sentOtps) {
            $mock->shouldReceive('sendOtpEmail')
                ->twice()
                ->andReturnUsing(function ($member, $toEmail, $otp, $minutes) use (&$sentOtps) {
                    $sentOtps[] = $otp;
                });
        });

        $plan = MembershipPlan::first();

        $memberA = Member::create([
            'member_code' => '1346',
            'full_name' => 'Member A',
            'email' => null,
            'phone' => '081311112222',
            'password' => Hash::make('temp-sheets-pass-1346'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'expired',
            'payment_status' => 'paid',
            'requires_registration_fee' => false,
            'end_date' => today()->subDays(5)->toDateString(),
        ]);

        Member::create([
            'member_code' => '1347',
            'full_name' => 'Member Sudah Aktif',
            'email' => 'sudahaktif@gmail.com',
            'phone' => '081399998888',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // 1. Non-Gmail email rejected
        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '1346',
            'phone' => '081311112222',
            'email' => 'bukan@yahoo.com',
        ])->assertSessionHasErrors('email');

        // 2. Wrong phone rejected
        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '1346',
            'phone' => '081300000000',
            'email' => 'member1346@gmail.com',
        ])->assertSessionHasErrors('member_code');

        // 3. Duplicate Gmail rejected
        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '1346',
            'phone' => '081311112222',
            'email' => 'sudahaktif@gmail.com',
        ])->assertSessionHasErrors('email');

        // 4. Already-activated member rejected
        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '1347',
            'phone' => '081399998888',
            'email' => 'baru1347@gmail.com',
        ])->assertSessionHasErrors('member_code');

        // 5. Bypassing OTP to set password directly is rejected
        $this->post('/aktivasi/buat-password', [
            'password' => 'BypassAttempt123',
            'password_confirmation' => 'BypassAttempt123',
        ])->assertRedirect('/aktivasi');
        $this->assertNull($memberA->fresh()->email);

        // 6. Send valid OTP
        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '1346',
            'phone' => '081311112222',
            'email' => 'member1346@gmail.com',
        ])->assertRedirect('/aktivasi');

        // 7. Resend within 60s cooldown is blocked
        $this->post('/aktivasi/kirim-ulang')
            ->assertSessionHas('error');

        // 8. 5 wrong OTP attempts lock out verification
        for ($i = 0; $i < 5; $i++) {
            $this->post('/aktivasi/verifikasi-otp', ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }
        $otpRecord = \App\Models\MemberActivationOtp::where('member_id', $memberA->id)->firstOrFail();
        $this->assertSame(5, $otpRecord->attempts);

        // 6th attempt even with potentially valid format is blocked by attempt limit
        $this->post('/aktivasi/verifikasi-otp', ['otp' => '123456'])
            ->assertSessionHasErrors('otp');

        // 9. Resend after 60s cooldown resets attempts and issues new OTP
        $this->travel(61)->seconds();
        $this->post('/aktivasi/kirim-ulang')
            ->assertRedirect('/aktivasi')
            ->assertSessionHas('success');

        $this->assertCount(2, $sentOtps);
        $newOtp = $sentOtps[1];

        // 10. Expired OTP (> 5 minutes) is rejected
        $this->travel(6)->minutes();
        $this->post('/aktivasi/verifikasi-otp', ['otp' => $newOtp])
            ->assertSessionHasErrors('otp');
        $this->assertNull($memberA->fresh()->email);
    }

    public function test_gmail_oauth_connection_is_admin_only_stores_encrypted_refresh_token_and_sends_otp_via_gmail_api(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code' => '1399',
            'full_name' => 'Member Uji OAuth',
            'email' => 'member1399@gmail.com',
            'phone' => '081377778888',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // 1. Guest & Member cannot access Gmail OAuth routes
        $this->get('/google/oauth/connect')->assertRedirect('/login');
        $this->get('/google/oauth/callback?code=fake&state=fake')->assertRedirect('/login');
        $this->post('/admin/google/oauth/disconnect')->assertRedirect('/login');

        $this->actingAs($member, 'member')->get('/google/oauth/connect')->assertRedirect('/login');
        $this->actingAs($member, 'member')->get('/google/oauth/callback?code=fake&state=fake')->assertRedirect('/login');
        $this->actingAs($member, 'member')->post('/admin/google/oauth/disconnect')->assertRedirect('/login');

        // 2. Admin can initiate OAuth connect (verify scope gmail.send & redirect URI)
        $admin = Admin::create([
            'name' => 'Admin OAuth',
            'email' => 'admin-oauth@primefitness.test',
            'password' => Hash::make('admin1234'),
        ]);

        $this->assertSame('http://127.0.0.1:8002/google/oauth/callback', config('services.google.gmail.redirect_uri'));
        $this->assertSame('primefitnessstudio2@gmail.com', config('services.google.gmail.sender_email'));

        $connectRes = $this->actingAs($admin, 'admin')->get('/google/oauth/connect');
        $connectRes->assertRedirect();
        $authUrl = $connectRes->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com', $authUrl);
        $this->assertStringContainsString('gmail.send', $authUrl);
        $this->assertStringContainsString(urlencode('http://127.0.0.1:8002/google/oauth/callback'), $authUrl);

        // 3. Invalid OAuth state is rejected
        $this->actingAs($admin, 'admin')
            ->get('/google/oauth/callback?code=dummy&state=wrong-state')
            ->assertRedirect('/admin/dashboard')
            ->assertSessionHas('error');

        // 4. Encrypted refresh token storage & hidden serialization
        $tokenRecord = \App\Models\GoogleOAuthToken::create([
            'provider' => 'gmail',
            'email' => 'primefitnessstudio2@gmail.com',
            'access_token' => 'ya29.test-access-token',
            'refresh_token' => '1//0g-test-refresh-token',
            'expires_at' => now()->addMinutes(50),
            'scopes' => \Google\Service\Gmail::GMAIL_SEND,
            'connected_by_admin_id' => $admin->id,
        ]);

        $rawRow = \Illuminate\Support\Facades\DB::table('google_oauth_tokens')->where('id', $tokenRecord->id)->first();
        $this->assertNotSame('1//0g-test-refresh-token', $rawRow->refresh_token);
        $this->assertNotSame('ya29.test-access-token', $rawRow->access_token);
        $this->assertSame('1//0g-test-refresh-token', $tokenRecord->fresh()->refresh_token);
        $this->assertArrayNotHasKey('refresh_token', $tokenRecord->toArray());
        $this->assertArrayNotHasKey('access_token', $tokenRecord->toArray());

        // 5. GmailApiService builds valid RFC 2822 base64url message and sends via Gmail API
        $capturedRaw = null;
        $gmailService = new class ($capturedRaw) extends \App\Services\GmailApiService {
            public function __construct(public ?string &$capturedRaw) {}

            protected function sendRawGmailMessage(\Google\Client $client, \Google\Service\Gmail\Message $message): void
            {
                $this->capturedRaw = $message->getRaw();
            }
        };

        $gmailService->sendOtpEmail($member, 'member1399@gmail.com', '654321', 5);
        $this->assertNotNull($capturedRaw);

        $decodedMime = base64_decode(strtr($capturedRaw, '-_', '+/'));
        $this->assertStringContainsString('From: Prime Fitness Studio <primefitnessstudio2@gmail.com>', $decodedMime);
        $this->assertStringContainsString('To: <member1399@gmail.com>', $decodedMime);

        // 6. Admin can disconnect Gmail OAuth
        $this->actingAs($admin, 'admin')
            ->post('/admin/google/oauth/disconnect')
            ->assertRedirect('/admin/dashboard')
            ->assertSessionHas('success');
        $this->assertFalse(app(\App\Services\GmailApiService::class)->isConnected());
    }

    public function test_member_activation_matches_leading_zero_phone_numeric_code_and_auto_syncs_from_sheets(): void
    {
        $sent = [];
        $this->mock(\App\Services\GmailApiService::class, function ($mock) use (&$sent) {
            $mock->shouldReceive('sendOtpEmail')
                ->twice()
                ->andReturnUsing(function ($member, $toEmail, $otp) use (&$sent) {
                    $sent[] = ['member_code' => $member->member_code, 'email' => $toEmail, 'otp' => $otp];
                });
        });

        // Case 1: Member not yet in MySQL, exists in Google Sheets with numeric phone (no leading 0)
        $sheetsMock = \Mockery::mock(\App\Services\GoogleSheetsService::class)->makePartial();
        $sheetsMock->shouldReceive('getMembers')
            ->once()
            ->andReturn([
                'spreadsheet' => 'DAFTAR_MEMBER_PRIME_FITNESS',
                'sheet' => 'DAFTAR',
                'members' => [[
                    'sheet_row' => 4,
                    'nama' => 'Member Sheets Belum Sync',
                    'no_member' => '45',
                    'tanggal_aktif' => today()->addDays(20)->format('d/m/Y'),
                    'keterangan' => 'Aktif',
                    'masa_aktif' => '20',
                    'no_telephone' => '81234567890',
                ]],
            ]);
        $this->app->instance(\App\Services\GoogleSheetsService::class, $sheetsMock);

        // User enters numeric member code with leading zero (0045) and phone with leading zero (081234567890)
        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '0045',
            'phone' => '081234567890',
            'email' => 'member45@gmail.com',
        ])->assertRedirect('/aktivasi')
          ->assertSessionHas('success');

        $syncedMember = Member::where('member_code', '45')->firstOrFail();
        $this->assertSame('active', $syncedMember->status);
        $this->assertSame('member45@gmail.com', $sent[0]['email']);

        // Case 2: Phone stored with +62 0... or trailing .0 matches user input with leading 0
        $plan = MembershipPlan::first();
        Member::create([
            'member_code' => '0099',
            'full_name' => 'Member Numeric 0099',
            'email' => null,
            'phone' => '+62 0813-2222-3333',
            'password' => Hash::make('temp-pass-99'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $this->post('/aktivasi/kirim-otp', [
            'member_code' => '99',
            'phone' => '081322223333',
            'email' => 'member99@gmail.com',
        ])->assertRedirect('/aktivasi')
          ->assertSessionHas('success');

        $this->assertSame('member99@gmail.com', $sent[1]['email']);
    }

    public function test_personal_trainer_options_total_calculation_and_two_way_sync(): void
    {
        \Illuminate\Support\Facades\Cache::put('google_sheets_members_synced_recently', true, now()->addSeconds(30));

        $admin = Admin::create([
            'name' => 'Admin PT',
            'email' => 'adminpt@example.com',
            'password' => Hash::make('adminpass123'),
        ]);

        $plan = MembershipPlan::where('duration_months', 1)->firstOrFail();
        $onoy = \App\Models\PersonalTrainer::where('slug', 'onoy')->firstOrFail();
        $rinny = \App\Models\PersonalTrainer::where('slug', 'rinny')->firstOrFail();

        $member = Member::create([
            'member_code' => '9501',
            'full_name' => 'Member PT Test',
            'email' => 'memberpt@example.com',
            'phone' => '081200009501',
            'password' => Hash::make('secret1234'),
            'plan_id' => $plan->id,
            'category' => 'general',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'requires_registration_fee' => false,
        ]);

        // 1. Halaman pembayaran tampil opsi "Tidak Memakai PT" serta 4 coach terpisah
        $page = $this->actingAs($member, 'member')->get('/pembayaran');
        $page->assertOk();
        $page->assertSee('Tidak Memakai PT');
        $page->assertSee('COACH RINNY');
        $page->assertSee('COACH DONNI');
        $page->assertSee('COACH WENDI');
        $page->assertSee('COACH ONOY');
        $page->assertSee('Rp 480.000');
        $page->assertSee('Rp 1.200.000');
        $page->assertSee('free 1 sesi');

        // 2. Memilih "Tidak Memakai PT" tidak memungut biaya PT
        $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'pt_selection' => 'none',
            'method' => 'cash',
        ])->assertRedirect('/pembayaran');

        $noPtPayment = \App\Models\Payment::where('member_id', $member->id)->latest('id')->firstOrFail();
        $this->assertNull($noPtPayment->personal_trainer_id);
        $this->assertSame(0, $noPtPayment->pt_amount);
        $this->assertSame($plan->general_price, $noPtPayment->amount);

        // Batalkan tagihan tanpa PT untuk ganti ke membership + Coach Onoy 12x sesi
        $this->actingAs($member, 'member')->post("/pembayaran/{$noPtPayment->id}/cancel")
            ->assertRedirect('/pembayaran');

        // 3. Memilih Membership + Coach Onoy 12x sesi -> harga ditotalin (160.000 + 1.200.000 = 1.360.000)
        $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'pt_selection' => $onoy->id . ':12',
            'method' => 'qris',
        ])->assertRedirect('/pembayaran');

        $ptPayment = \App\Models\Payment::where('member_id', $member->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $this->assertSame($onoy->id, $ptPayment->personal_trainer_id);
        $this->assertSame(12, $ptPayment->pt_sessions);
        $this->assertSame(1, $ptPayment->pt_bonus_sessions);
        $this->assertSame(1200000, $ptPayment->pt_amount);
        $this->assertSame($plan->general_price + 1200000, $ptPayment->amount);

        // 4. Admin melihat tagihan PT dan konfirmasi lunas -> Beranda member menampilkan USING PT "ONOY"
        $this->actingAs($admin, 'admin')->get('/admin/payments')
            ->assertOk()
            ->assertSee('Coach Onoy')
            ->assertSee('1.360.000');

        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember')->twice();
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        $this->actingAs($admin, 'admin')->patch("/admin/payments/{$ptPayment->id}/approve")
            ->assertSessionHas('success');

        $member->refresh();
        $this->assertSame($onoy->id, $member->personal_trainer_id);
        $this->assertSame(12, $member->pt_sessions);
        $this->assertSame(1, $member->pt_bonus_sessions);

        $dashboard = $this->actingAs($member, 'member')->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('USING PT &quot;ONOY&quot;', false);
        $dashboard->assertSee('Coach Onoy');
        $dashboard->assertSee('12x sesi (+free 1 sesi)');

        // 5. Dua arah Admin -> Member: Admin ubah PT ke Coach Rinny 6x sesi -> beranda member ikut berubah
        $this->actingAs($admin, 'admin')->put("/admin/members/{$member->id}", [
            'full_name' => $member->full_name,
            'phone' => $member->phone,
            'email' => $member->email,
            'category' => $member->category,
            'plan_id' => $plan->id,
            'pt_selection' => $rinny->id . ':6',
            'start_date' => $member->start_date->toDateString(),
            'end_date' => $member->end_date->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ])->assertRedirect(route('admin.members.show', $member));

        $dashboardAfter = $this->actingAs($member->fresh(), 'member')->get('/dashboard');
        $dashboardAfter->assertOk();
        $dashboardAfter->assertSee('USING PT &quot;RINNY&quot;', false);
        $dashboardAfter->assertSee('Coach Rinny');
        $dashboardAfter->assertSee('6x sesi');
    }

    public function test_admin_plans_manages_membership_and_pt_packages_with_two_way_sync(): void
    {
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        $admin = Admin::create([
            'name' => 'Admin Kelola Paket',
            'email' => 'adminpaket@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $plan = MembershipPlan::where('is_active', true)->firstOrFail();

        // 1. Halaman Kelola Paket menampilkan 2 tab: Paket Membership & Paket Personal Trainer
        $plansPage = $this->actingAs($admin, 'admin')->get('/admin/plans?tab=pt');
        $plansPage->assertOk();
        $plansPage->assertSee('Paket Membership');
        $plansPage->assertSee('Paket Personal Trainer');
        $plansPage->assertSee('Coach Rinny');
        $plansPage->assertSee('Coach Donni');
        $plansPage->assertSee('Coach Wendi');
        $plansPage->assertSee('Coach Onoy');

        // 2. Admin tambah Paket Personal Trainer baru -> otomatis muncul di halaman Pembayaran Member
        $createResponse = $this->actingAs($admin, 'admin')->post('/admin/plans/trainers', [
            'name' => 'Coach Budi',
            'short_name' => 'BUDI',
            'subtitle' => 'Strength & Conditioning',
            'specialties_text' => "Strength training\nMobility",
            'is_certified' => '1',
            'is_active' => '1',
            'packages' => [
                ['sessions' => 6, 'bonus_sessions' => 0, 'price' => 500000],
                ['sessions' => 10, 'bonus_sessions' => 1, 'price' => 850000],
            ],
        ]);
        $createResponse->assertRedirect('/admin/plans?tab=pt');

        $trainer = PersonalTrainer::where('short_name', 'BUDI')->firstOrFail();
        $this->assertSame('Coach Budi', $trainer->name);
        $this->assertTrue((bool) $trainer->is_certified);
        $this->assertCount(2, $trainer->session_packages);

        $member = Member::create([
            'member_code' => 'PRM-2026-PTADMIN',
            'full_name' => 'Member Test PT Admin',
            'phone' => '081234567892',
            'email' => 'memberptadmin@example.com',
            'category' => 'umum',
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        $memberPaymentsPage = $this->actingAs($member, 'member')->get('/pembayaran');
        $memberPaymentsPage->assertOk();
        $memberPaymentsPage->assertSee('COACH BUDI');
        $memberPaymentsPage->assertSee('Rp 500.000');

        // 3. Admin edit harga & nama Paket PT + assign ke member -> perubahan sinkron dua arah ke Pembayaran & Beranda Member
        $updateResponse = $this->actingAs($admin, 'admin')->put("/admin/plans/trainers/{$trainer->id}", [
            'name' => 'Coach Budi Baru',
            'short_name' => 'BUDIBARU',
            'subtitle' => 'Certified Performance Coach',
            'specialties_text' => "Hypertrophy\nFat loss",
            'is_certified' => '1',
            'is_active' => '1',
            'packages' => [
                ['sessions' => 6, 'bonus_sessions' => 0, 'price' => 525000],
            ],
        ]);
        $updateResponse->assertRedirect('/admin/plans?tab=pt');

        $memberPaymentsUpdated = $this->actingAs($member->fresh(), 'member')->get('/pembayaran');
        $memberPaymentsUpdated->assertOk();
        $memberPaymentsUpdated->assertSee('COACH BUDI BARU');
        $memberPaymentsUpdated->assertSee('Rp 525.000');

        $member->update([
            'personal_trainer_id' => $trainer->id,
            'pt_sessions' => 6,
            'pt_bonus_sessions' => 0,
            'pt_amount' => 525000,
        ]);

        $memberDashboard = $this->actingAs($member->fresh(), 'member')->get('/dashboard');
        $memberDashboard->assertOk();
        $memberDashboard->assertSee('USING PT &quot;BUDIBARU&quot;', false);
        $memberDashboard->assertSee('Coach Budi Baru');

        // 4. Paket PT yang sedang dipakai member tidak boleh dihapus; setelah dilepas baru bisa dihapus
        $blockedDelete = $this->actingAs($admin, 'admin')->delete("/admin/plans/trainers/{$trainer->id}");
        $blockedDelete->assertRedirect('/admin/plans?tab=pt');
        $blockedDelete->assertSessionHas('error');
        $this->assertDatabaseHas('personal_trainers', ['id' => $trainer->id]);

        $member->update([
            'personal_trainer_id' => null,
            'pt_sessions' => null,
            'pt_bonus_sessions' => 0,
            'pt_amount' => 0,
        ]);

        $allowedDelete = $this->actingAs($admin, 'admin')->delete("/admin/plans/trainers/{$trainer->id}");
        $allowedDelete->assertRedirect('/admin/plans?tab=pt');
        $allowedDelete->assertSessionHas('success');
        $this->assertDatabaseMissing('personal_trainers', ['id' => $trainer->id]);
    }

    public function test_asah_partner_logo_rendered_across_pages(): void
    {
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        $this->assertFileExists(public_path('images/asah-partner.png'));

        $this->get('/')->assertOk()->assertSee('asah-partner.png');
        $this->get('/login')->assertOk()->assertSee('asah-partner.png');
        $this->get('/register')->assertOk()->assertSee('asah-partner.png');

        $plan = MembershipPlan::where('is_active', true)->firstOrFail();
        $member = Member::create([
            'member_code' => 'PRM-2026-ASAH',
            'full_name' => 'Member Logo Asah',
            'phone' => '081234567893',
            'email' => 'memberasah@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        $this->actingAs($member, 'member')->get('/dashboard')->assertOk()->assertSee('asah-partner.png');
        $this->actingAs($member, 'member')->get('/pembayaran')->assertOk()->assertSee('asah-partner.png');
        $this->actingAs($member, 'member')->get('/profile')->assertOk()->assertSee('asah-partner.png');

        $admin = Admin::create([
            'name' => 'Admin Logo Asah',
            'email' => 'adminasah@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $this->actingAs($admin, 'admin')->get('/admin/dashboard')->assertOk()->assertSee('asah-partner.png');
    }

    public function test_pt_session_deduction_updates_member_display_and_ends_with_status_message(): void
    {
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        $admin = Admin::create([
            'name' => 'Admin Sesi PT',
            'email' => 'adminsesipt@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $plan = MembershipPlan::where('is_active', true)->firstOrFail();
        $rinny = PersonalTrainer::where('slug', 'rinny')->firstOrFail();

        $member = Member::create([
            'member_code' => '9901',
            'full_name' => 'Member Sesi PT',
            'phone' => '081234567894',
            'email' => 'membersesipt@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'personal_trainer_id' => $rinny->id,
            'pt_sessions' => 6,
            'pt_bonus_sessions' => 0,
            'pt_sessions_used' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        // Awal: 6x sesi tersisa (0/6 selesai)
        $this->actingAs($member, 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('USING PT &quot;RINNY&quot;', false)
            ->assertSee('Sisa 6x sesi (0/6 selesai)');

        // Admin catat 2 pertemuan PT selesai + 1 lewat check-in
        $this->actingAs($admin, 'admin')->post("/admin/members/{$member->id}/pt-session", ['notes' => 'Upper body'])
            ->assertSessionHas('success');
        $this->actingAs($admin, 'admin')->post("/admin/members/{$member->id}/pt-session", ['notes' => 'Leg day'])
            ->assertSessionHas('success');
        $this->actingAs($admin, 'admin')->post('/admin/check-ins', [
            'member_code' => '9901',
            'complete_pt_session' => '1',
        ])->assertSessionHas('success');

        $member->refresh();
        $this->assertSame(3, $member->pt_sessions_used);
        $this->assertSame(3, $member->pt_remaining_sessions);
        $this->assertDatabaseCount('pt_session_logs', 3);

        // Tampilan member berkurang & admin bisa cek jumlah selesai + riwayat
        $this->actingAs($member, 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('Sisa 3x sesi (3/6 selesai)');

        $this->actingAs($admin, 'admin')->get("/admin/members/{$member->id}")
            ->assertOk()
            ->assertSee('Selesai 3x dari 6 sesi (Sisa 3x)')
            ->assertSee('Pertemuan ke-3')
            ->assertSee('Upper body');

        $this->actingAs($admin, 'admin')->get('/admin/members')
            ->assertOk()
            ->assertSee('Sisa 3x (3/6 selesai)');

        // Admin batalkan 1 pertemuan terakhir (undo) -> kembali ke 2 selesai, sisa 4
        $this->actingAs($admin, 'admin')->delete("/admin/members/{$member->id}/pt-session")
            ->assertSessionHas('success');
        $this->assertSame(2, $member->fresh()->pt_sessions_used);

        // Selesaikan sisa 4 pertemuan sampai habis
        for ($i = 0; $i < 4; $i++) {
            $this->actingAs($admin, 'admin')->post("/admin/members/{$member->id}/pt-session")
                ->assertSessionHas('success');
        }

        $member->refresh();
        $this->assertTrue($member->is_pt_ended);
        $this->assertSame(0, $member->pt_remaining_sessions);

        // Tampilan member & admin menampilkan "Pertemuan sesi berakhir"
        $this->actingAs($member, 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('Pertemuan sesi berakhir');

        $this->actingAs($admin, 'admin')->get("/admin/members/{$member->id}")
            ->assertOk()
            ->assertSee('Pertemuan sesi berakhir');

        // Jika sudah habis, pengurangan tambahan ditolak dengan flash error
        $this->actingAs($admin, 'admin')->post("/admin/members/{$member->id}/pt-session")
            ->assertSessionHas('error');
    }

    public function test_admin_payments_separates_membership_and_pt_prices_filters_and_persists_date_search(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Pembayaran Filter',
            'email' => 'adminpayfilter@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $plan = MembershipPlan::where('is_active', true)->orderBy('duration_months')->firstOrFail();
        $donni = PersonalTrainer::where('slug', 'donni')->firstOrFail();

        $memberA = Member::create([
            'member_code' => '8801',
            'full_name' => 'Azqya Member',
            'phone' => '081200001111',
            'email' => 'azqya@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'start_date' => '2026-12-15',
            'end_date' => '2027-01-15',
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        $memberB = Member::create([
            'member_code' => '8802',
            'full_name' => 'Moli Tanpa PT',
            'phone' => '081200002222',
            'email' => 'moliplain@example.com',
            'category' => 'student',
            'plan_id' => $plan->id,
            'start_date' => '2026-11-10',
            'end_date' => '2026-12-10',
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        // Transaksi 1: Selasa, 15 Desember 2026 — Membership + PT Coach Donni (18x)
        \App\Models\Payment::create([
            'reference' => 'PAY-TEST-PT-15DEC',
            'member_id' => $memberA->id,
            'plan_id' => $plan->id,
            'personal_trainer_id' => $donni->id,
            'pt_sessions' => 18,
            'pt_bonus_sessions' => 2,
            'package_amount' => 160000,
            'registration_fee' => 0,
            'pt_amount' => 1800000,
            'amount' => 1960000,
            'status' => 'paid',
            'method' => 'qris',
            'paid_at' => '2026-12-15', // Selasa
            'period_start' => '2026-12-15',
            'period_end' => '2027-01-15',
        ]);

        // Transaksi 2: Selasa, 10 November 2026 — Membership Saja (Tanpa PT)
        \App\Models\Payment::create([
            'reference' => 'PAY-TEST-MEM-10NOV',
            'member_id' => $memberB->id,
            'plan_id' => $plan->id,
            'personal_trainer_id' => null,
            'pt_sessions' => null,
            'pt_bonus_sessions' => 0,
            'package_amount' => 140000,
            'registration_fee' => 0,
            'pt_amount' => 0,
            'amount' => 140000,
            'status' => 'paid',
            'method' => 'cash',
            'paid_at' => '2026-11-10', // Selasa
            'period_start' => '2026-11-10',
            'period_end' => '2026-12-10',
        ]);

        // 1. Tampilan awal memisahkan harga Paket Membership, Paket PT, Total Biaya, dan Hari/Tanggal/Bulan/Tahun
        $indexRes = $this->actingAs($admin, 'admin')->get('/admin/payments');
        $indexRes->assertOk();
        $indexRes->assertSee('Paket Membership');
        $indexRes->assertSee('Paket PT');
        $indexRes->assertSee('Total Biaya');
        $indexRes->assertSee('Rp 160.000');
        $indexRes->assertSee('Rp 1.800.000');
        $indexRes->assertSee('Rp 1.960.000');
        $indexRes->assertSee('Selasa');
        $indexRes->assertSee('15 Desember 2026');
        $indexRes->assertSee('10 November 2026');

        // Ringkasan akumulasi terpisah: Membership 300.000, PT 1.800.000, Total 2.100.000
        $indexRes->assertSee('Rp 300.000');
        $indexRes->assertSee('Rp 2.100.000');

        // 2. Filter Pembayaran PT vs Membership Saja (melalui status maupun package_type)
        $ptOnlyRes = $this->actingAs($admin, 'admin')->get('/admin/payments?package_type=with_pt');
        $ptOnlyRes->assertOk();
        $ptOnlyRes->assertSee('PAY-TEST-PT-15DEC');
        $ptOnlyRes->assertDontSee('PAY-TEST-MEM-10NOV');

        $memViaStatusRes = $this->actingAs($admin, 'admin')->get('/admin/payments?status=membership_only');
        $memViaStatusRes->assertOk();
        $memViaStatusRes->assertSee('PAY-TEST-MEM-10NOV');
        $memViaStatusRes->assertDontSee('PAY-TEST-PT-15DEC');

        // 3. Filter Hari, Tanggal, Bulan, Tahun + filter tersimpan otomatis (persisted) sampai Reset
        $dateRes = $this->actingAs($admin, 'admin')->get('/admin/payments?status=&package_type=&day_of_week=2&day=15&month=12&year=2026');
        $dateRes->assertOk();
        $dateRes->assertSee('PAY-TEST-PT-15DEC');
        $dateRes->assertDontSee('PAY-TEST-MEM-10NOV');
        $dateRes->assertSee('Filter Tersimpan Aktif');

        // Kembali ke /admin/payments tanpa query -> filter masih tersimpan dari session
        $persistedRes = $this->actingAs($admin, 'admin')->get('/admin/payments');
        $persistedRes->assertOk();
        $persistedRes->assertSee('PAY-TEST-PT-15DEC');
        $persistedRes->assertDontSee('PAY-TEST-MEM-10NOV');

        // Reset filter -> menampilkan kembali semua transaksi
        $resetRes = $this->actingAs($admin, 'admin')->get('/admin/payments?reset=1');
        $resetRes->assertRedirect('/admin/payments');

        $afterReset = $this->actingAs($admin, 'admin')->get('/admin/payments');
        $afterReset->assertOk();
        $afterReset->assertSee('PAY-TEST-PT-15DEC');
        $afterReset->assertSee('PAY-TEST-MEM-10NOV');
    }

    public function test_pt_package_expiry_days_late_penalty_and_two_way_reactivation_sync(): void
    {
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember');
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        $admin = Admin::create([
            'name' => 'Admin PT Expiry',
            'email' => 'adminptexp@example.com',
            'password' => Hash::make('secret123'),
        ]);

        // 1. Cek default durasi expired: 6 sesi = 21 hari, 12 sesi = 42 hari, 18 sesi = 63 hari
        $onoy = PersonalTrainer::where('slug', 'onoy')->firstOrFail();
        $this->assertSame(21, $onoy->findSessionPackage(6)['expiry_days']);
        $this->assertSame(42, $onoy->findSessionPackage(12)['expiry_days']);
        $this->assertSame(63, $onoy->findSessionPackage(18)['expiry_days']);

        $this->actingAs($admin, 'admin')->get('/admin/plans?tab=pt')
            ->assertOk()
            ->assertSee('Expired 21 hari')
            ->assertSee('Expired 42 hari')
            ->assertSee('Expired 63 hari');

        // 2. Cek seluruh tingkatan denda keterlambatan PT
        $this->assertSame(0, Member::calculatePtLatePenaltyForDays(2));
        $this->assertSame(25000, Member::calculatePtLatePenaltyForDays(3));
        $this->assertSame(50000, Member::calculatePtLatePenaltyForDays(7));
        $this->assertSame(100000, Member::calculatePtLatePenaltyForDays(14));
        $this->assertSame(150000, Member::calculatePtLatePenaltyForDays(21));
        $this->assertSame(200000, Member::calculatePtLatePenaltyForDays(30));

        $plan = MembershipPlan::where('is_active', true)->orderBy('duration_months')->firstOrFail();
        $member = Member::create([
            'member_code' => '7701',
            'full_name' => 'Member PT Expired',
            'phone' => '081277770001',
            'email' => 'ptexpired@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'personal_trainer_id' => $onoy->id,
            'pt_sessions' => 12,
            'pt_bonus_sessions' => 1,
            'pt_sessions_used' => 3,
            'pt_started_at' => today()->subDays(52)->toDateString(),
            'pt_expires_at' => today()->subDays(10)->toDateString(), // Lewat 10 hari -> denda Rp 50.000
            'start_date' => today()->subDays(15)->toDateString(),
            'end_date' => today()->addDays(15)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'requires_registration_fee' => false,
            'password' => Hash::make('member123'),
        ]);

        // 3. Dashboard member menampilkan status expired + denda Rp 50.000
        $this->actingAs($member, 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('Masa Aktif PT Expired')
            ->assertSee('Lewat 10 hari')
            ->assertSee('Denda Rp 50.000')
            ->assertSee('Aktifkan Kembali PT');

        // 4. Halaman pembayaran member otomatis memuat denda Rp 50.000 saat reaktivasi jasa PT
        $this->actingAs($member, 'member')->get('/pembayaran')
            ->assertOk()
            ->assertSee('Expired 21 hari')
            ->assertSee('Expired 42 hari')
            ->assertSee('Expired 63 hari')
            ->assertSee('Aktifkan Kembali Jasa PT Saat Ini')
            ->assertSee('Rp 50.000');

        $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'pt_selection' => 'reactivate',
            'method' => 'qris',
        ])->assertRedirect('/pembayaran');

        $reactivationPay = \App\Models\Payment::where('member_id', $member->id)->where('status', 'pending')->firstOrFail();
        $this->assertSame(0, $reactivationPay->pt_amount);
        $this->assertSame(50000, $reactivationPay->pt_penalty_amount);
        $this->assertSame($plan->general_price + 50000, $reactivationPay->amount);

        // Admin melihat denda di Pembayaran Admin dan menyetujui pembayaran
        $this->actingAs($admin, 'admin')->get('/admin/payments')
            ->assertOk()
            ->assertSee('Denda PT Rp 50.000');

        $this->actingAs($admin, 'admin')->patch("/admin/payments/{$reactivationPay->id}/approve")
            ->assertSessionHas('success');

        $member->refresh();
        // Sisa sesi sebelumnya (3 sudah selesai dari 13) tetap terjaga dan masa aktif PT diperbarui 42 hari
        $this->assertSame(3, $member->pt_sessions_used);
        $this->assertFalse($member->is_pt_expired);
        $this->assertSame(today()->addDays(42)->toDateString(), $member->pt_expires_at->toDateString());

        $this->actingAs($member, 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('42 hari tersisa');

        // 5. Dua arah Admin -> Member: Admin ubah masa aktif PT ke 21 hari lewat lalu (expired 21 hari -> denda Rp 150.000)
        $this->actingAs($admin, 'admin')->put("/admin/members/{$member->id}", [
            'full_name' => $member->full_name,
            'phone' => $member->phone,
            'email' => $member->email,
            'category' => $member->category,
            'plan_id' => $plan->id,
            'pt_selection' => $onoy->id . ':12',
            'pt_sessions_used' => 3,
            'pt_started_at' => today()->subDays(63)->toDateString(),
            'pt_expires_at' => today()->subDays(21)->toDateString(),
            'start_date' => $member->start_date->toDateString(),
            'end_date' => $member->end_date->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ])->assertRedirect(route('admin.members.show', $member));

        $this->actingAs($member->fresh(), 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('Lewat 21 hari')
            ->assertSee('Denda Rp 150.000');
    }

    public function test_pt_expiry_and_overdue_reminders_in_admin_and_member_dashboard(): void
    {
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        config(['services.fonnte.token' => 'test-fonnte-token']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $admin = Admin::create([
            'name' => 'Admin Reminder PT',
            'email' => 'adminrempt@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $plan = MembershipPlan::where('is_active', true)->orderBy('duration_months')->firstOrFail();
        $wendi = PersonalTrainer::where('slug', 'wendi')->firstOrFail();
        $donni = PersonalTrainer::where('slug', 'donni')->firstOrFail();

        // Member 1: PT habis 3 hari lagi (membership masih 30 hari lagi)
        $mExpiring3 = Member::create([
            'member_code' => '6601',
            'full_name' => 'Member PT H-3',
            'phone' => '081266660001',
            'email' => 'pth3@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'personal_trainer_id' => $wendi->id,
            'pt_sessions' => 6,
            'pt_bonus_sessions' => 0,
            'pt_sessions_used' => 2,
            'pt_started_at' => today()->subDays(18)->toDateString(),
            'pt_expires_at' => today()->addDays(3)->toDateString(),
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        // Member 2: PT lewat 14 hari (denda Rp 100.000)
        $mOverdue14 = Member::create([
            'member_code' => '6602',
            'full_name' => 'Member PT Lewat 14',
            'phone' => '081266660002',
            'email' => 'ptl14@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'personal_trainer_id' => $donni->id,
            'pt_sessions' => 12,
            'pt_bonus_sessions' => 1,
            'pt_sessions_used' => 4,
            'pt_started_at' => today()->subDays(56)->toDateString(),
            'pt_expires_at' => today()->subDays(14)->toDateString(),
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        // Member 3: PT lewat 32 hari (masuk >=30 hari, denda Rp 200.000)
        $mOverdue32 = Member::create([
            'member_code' => '6603',
            'full_name' => 'Member PT Lewat 32',
            'phone' => '081266660003',
            'email' => 'ptl32@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'personal_trainer_id' => $wendi->id,
            'pt_sessions' => 18,
            'pt_bonus_sessions' => 0,
            'pt_sessions_used' => 5,
            'pt_started_at' => today()->subDays(95)->toDateString(),
            'pt_expires_at' => today()->subDays(32)->toDateString(),
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'password' => Hash::make('member123'),
        ]);

        // 1. Dashboard Member menampilkan reminder 3 hari lagi habis
        $this->actingAs($mExpiring3, 'member')->get('/dashboard')
            ->assertOk()
            ->assertSee('Pengingat Sesi PT:')
            ->assertSee('tinggal')
            ->assertSee('3 hari lagi')
            ->assertSee('Perpanjang Sesi PT');

        // 2. Halaman Reminder Admin menampilkan kartu & filter H-3 dan Lewat 3/7/14/21/30 hari
        $this->actingAs($admin, 'admin')->get('/admin/analytics?category=pt_expiring&pt_expiring_days=3')
            ->assertOk()
            ->assertSee('Reminder PT Segera Habis')
            ->assertSee('Reminder PT Lewat Expired')
            ->assertSee('Member PT H-3')
            ->assertSee('Coach Wendi')
            ->assertSee('tinggal 3 hari lagi')
            ->assertDontSee('Member PT Lewat 14');

        $this->actingAs($admin, 'admin')->get('/admin/analytics?category=pt_expired&pt_overdue_days=14')
            ->assertOk()
            ->assertSee('Member PT Lewat 14')
            ->assertSee('Member PT Lewat 32')
            ->assertSee('sudah lewat dari 14 hari')
            ->assertSee('Denda Rp 100.000')
            ->assertDontSee('Member PT H-3');

        $this->actingAs($admin, 'admin')->get('/admin/analytics?category=pt_expired&pt_overdue_days=30')
            ->assertOk()
            ->assertSee('Member PT Lewat 32')
            ->assertDontSee('Member PT Lewat 14');

        // 3. Kirim reminder WhatsApp PT (reminder_type=pt) berhasil meski end_date membership masih 30 hari
        $this->actingAs($admin, 'admin')->post('/admin/analytics/send-reminder', [
            'member_id' => $mOverdue14->id,
            'reminder_type' => 'pt',
            'message' => 'Halo Member PT Lewat 14, apakah mau diperpanjang sesi PT bersama Coach Donni karena sudah lewat dari 14 hari?',
        ])->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request['target'] === '081266660002'
                && str_contains($request['message'], 'Coach Donni');
        });
    }

    public function test_additional_new_card_fee_management_and_two_way_payment_sync(): void
    {
        $this->mock(\App\Services\GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('upsertMember');
            $mock->shouldReceive('syncFromSheets')->andReturn(['created' => 0, 'updated' => 0, 'skipped' => 0, 'total_sheets' => 0]);
        });

        $admin = Admin::create([
            'name' => 'Admin New Card',
            'email' => 'adminnewcard@example.com',
            'password' => Hash::make('secret123'),
        ]);

        // 1. Kelola Paket -> Paket Membership menampilkan Additional New Card default Rp 25.000
        $this->actingAs($admin, 'admin')->get('/admin/plans')
            ->assertOk()
            ->assertSee('Additional New Card')
            ->assertSee('Rp 25.000')
            ->assertSee('Denda jika kartu member yang digunakan untuk perpanjang member hilang');

        $plan = MembershipPlan::where('is_active', true)->orderBy('duration_months')->firstOrFail();
        $member = Member::create([
            'member_code' => '5501',
            'full_name' => 'Member Kartu Hilang',
            'phone' => '081255550001',
            'email' => 'kartuhilang@example.com',
            'category' => 'general',
            'plan_id' => $plan->id,
            'start_date' => today()->subDays(25)->toDateString(),
            'end_date' => today()->addDays(5)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'requires_registration_fee' => false,
            'password' => Hash::make('member123'),
        ]);

        // 2. Member melihat opsi Additional New Card Rp 25.000 saat perpanjang dan memilihnya
        $this->actingAs($member, 'member')->get('/pembayaran')
            ->assertOk()
            ->assertSee('Additional New Card')
            ->assertSee('Rp 25.000');

        $this->actingAs($member, 'member')->post('/pembayaran', [
            'plan_id' => $plan->id,
            'pt_selection' => 'none',
            'additional_new_card' => '1',
            'method' => 'qris',
        ])->assertRedirect('/pembayaran');

        $memberPayment = \App\Models\Payment::where('member_id', $member->id)->where('status', 'pending')->firstOrFail();
        $this->assertSame(25000, $memberPayment->additional_card_fee);
        $this->assertSame($plan->general_price + 25000, $memberPayment->amount);

        // Admin melihat rincian Additional New Card di Riwayat Pembayaran & konfirmasi lunas
        $this->actingAs($admin, 'admin')->get('/admin/payments')
            ->assertOk()
            ->assertSee('Additional New Card Rp 25.000');

        $this->actingAs($admin, 'admin')->patch("/admin/payments/{$memberPayment->id}/approve")
            ->assertSessionHas('success');

        // 3. Dua arah Admin -> Member & Admin Create: ubah harga Additional New Card jadi Rp 30.000
        $this->actingAs($admin, 'admin')->put('/admin/plans/additional-new-card', [
            'name' => 'Additional New Card',
            'description' => 'Denda kartu member hilang saat perpanjang',
            'price' => 30000,
            'is_active' => '1',
        ])->assertRedirect('/admin/plans?tab=membership');

        $this->actingAs($member->fresh(), 'member')->get('/pembayaran')
            ->assertOk()
            ->assertSee('Rp 30.000');

        // 4. Admin mencatat pembayaran langsung dengan Additional New Card -> memakai nominal terbaru Rp 30.000
        $this->actingAs($admin, 'admin')->post('/admin/payments', [
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'pt_selection' => 'none',
            'additional_new_card' => '1',
            'amount' => $plan->general_price + 30000,
            'status' => 'paid',
            'method' => 'cash',
            'paid_at' => today()->toDateString(),
            'period_start' => today()->addDays(5)->toDateString(),
            'period_end' => today()->addMonths($plan->duration_months)->addDays(5)->toDateString(),
        ])->assertRedirect('/admin/payments');

        $adminPayment = \App\Models\Payment::where('member_id', $member->id)->where('status', 'paid')->latest('id')->firstOrFail();
        $this->assertSame(30000, $adminPayment->additional_card_fee);
        $this->assertSame($plan->general_price + 30000, $adminPayment->amount);
    }
}
