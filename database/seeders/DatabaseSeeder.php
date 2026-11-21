<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Member;
use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account
        Admin::firstOrCreate(
            ['email' => 'admin@primefitness.id'],
            [
                'name'     => 'Admin Prime Fitness',
                'password' => Hash::make('admin123'),
            ]
        );

        // Membership Plans
        $plans = [
            ['name' => '1 Bulan',  'duration_months' => 1,  'student_price' => 140000, 'general_price' => 160000, 'is_active' => true],
            ['name' => '3 Bulan',  'duration_months' => 3,  'student_price' => 400000, 'general_price' => 450000, 'is_active' => true],
            ['name' => '6 Bulan',  'duration_months' => 6,  'student_price' => 800000, 'general_price' => 890000, 'is_active' => true],
        ];

        foreach ($plans as $plan) {
            MembershipPlan::firstOrCreate(
                ['name' => $plan['name']],
                $plan
            );
        }

        $this->command->info('✓ Seeder selesai!');
        $this->command->info('  Admin: admin@primefitness.id | admin123');
        $this->command->info('  Paket: 1 Bulan, 3 Bulan, 6 Bulan sudah dibuat.');
    }
}
