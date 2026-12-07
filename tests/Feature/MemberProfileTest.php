<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Member;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (MembershipPlan::count() === 0) {
            $this->seed();
        }
    }

    public function test_guest_cannot_access_member_profile(): void
    {
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_authenticated_member_can_view_profile_with_bmi_and_checkins(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code'   => 'PRM-2026-PROF1',
            'full_name'     => 'Caya Ike',
            'email'         => 'caya@example.com',
            'phone'         => '081234567890',
            'password'      => Hash::make('password123'),
            'category'      => 'student',
            'plan_id'       => $plan->id,
            'status'        => 'active',
            'payment_status'=> 'paid',
            'birth_date'    => now()->subYears(21)->format('Y-m-d'),
            'gender'        => 'female',
            'height_cm'     => 175,
            'weight_kg'     => 67.5,
            'fitness_level' => 'beginner',
            'fitness_goal'  => 'Menjaga kebugaran rutin 3x seminggu',
        ]);

        CheckIn::create([
            'member_id'     => $member->id,
            'checked_in_at' => now(),
            'access_status' => 'allowed',
            'notes'         => 'Gym Training',
        ]);

        $response = $this->actingAs($member, 'member')->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('CAYA');
        $response->assertSee('PRM-2026-PROF1');
        $response->assertSee('Kelengkapan Profil');
        $response->assertSee('Body Mass Index');
        $response->assertSee('22.0');
        $response->assertSee('Normal');
        $response->assertSee('Informasi Pribadi');
        $response->assertSee('Gym Training');
    }

    public function test_authenticated_member_can_update_profile(): void
    {
        $plan = MembershipPlan::first();
        $member = Member::create([
            'member_code'    => 'PRM-2026-PROF2',
            'full_name'      => 'Member Lama',
            'email'          => 'lama@example.com',
            'phone'          => '081200000001',
            'password'       => Hash::make('password123'),
            'category'       => 'general',
            'plan_id'        => $plan->id,
            'status'         => 'active',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($member, 'member')->put('/profile', [
            'full_name'     => 'Member Baru',
            'phone'         => '081299998888',
            'birth_date'    => '2003-05-10',
            'gender'        => 'male',
            'height_cm'     => 175,
            'weight_kg'     => 67.5,
            'fitness_level' => 'intermediate',
            'address'       => 'Jl. Sudirman No. 10',
            'fitness_goal'  => 'Latihan kekuatan 4x seminggu',
        ]);

        $response->assertRedirect(route('member.profile'));
        $response->assertSessionHas('success');

        $member->refresh();
        $this->assertSame('Member Baru', $member->full_name);
        $this->assertSame('male', $member->gender);
        $this->assertSame(175.0, $member->height_cm);
        $this->assertSame(67.5, $member->weight_kg);
        $this->assertSame('intermediate', $member->fitness_level);
        $this->assertSame(22.0, $member->bmi);
    }
}
