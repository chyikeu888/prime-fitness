<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_trainers', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('short_name');
            $table->string('subtitle')->nullable();
            $table->boolean('is_certified')->default(false);
            $table->json('specialties');
            $table->json('session_packages');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('personal_trainers')->insert([
            [
                'slug'             => 'rinny',
                'name'             => 'Coach Rinny',
                'short_name'       => 'RINNY',
                'subtitle'         => null,
                'is_certified'     => false,
                'specialties'      => json_encode(['Body recomposition', 'Weight loss', 'Weight gain', 'Maintenance']),
                'session_packages' => json_encode([
                    ['sessions' => 6,  'bonus_sessions' => 0, 'price' => 480000],
                    ['sessions' => 12, 'bonus_sessions' => 0, 'price' => 960000],
                    ['sessions' => 18, 'bonus_sessions' => 0, 'price' => 1440000],
                ]),
                'is_active'        => true,
                'sort_order'       => 1,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'slug'             => 'donni',
                'name'             => 'Coach Donni',
                'short_name'       => 'DONNI',
                'subtitle'         => 'Dispora Kab. Bogor',
                'is_certified'     => true,
                'specialties'      => json_encode(['Muscle Gain', 'Fat loss', 'Maintenance', 'Body recomposition']),
                'session_packages' => json_encode([
                    ['sessions' => 6,  'bonus_sessions' => 0, 'price' => 600000],
                    ['sessions' => 12, 'bonus_sessions' => 1, 'price' => 1200000],
                    ['sessions' => 18, 'bonus_sessions' => 2, 'price' => 1800000],
                ]),
                'is_active'        => true,
                'sort_order'       => 2,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'slug'             => 'wendi',
                'name'             => 'Coach Wendi',
                'short_name'       => 'WENDI',
                'subtitle'         => 'Max academy sertified',
                'is_certified'     => true,
                'specialties'      => json_encode(['Body recomposition', 'Functional training', 'Strength training for sport', 'Boxing', 'Muscle gain', 'Fat loss']),
                'session_packages' => json_encode([
                    ['sessions' => 6,  'bonus_sessions' => 0, 'price' => 600000],
                    ['sessions' => 12, 'bonus_sessions' => 0, 'price' => 1200000],
                    ['sessions' => 18, 'bonus_sessions' => 0, 'price' => 1800000],
                ]),
                'is_active'        => true,
                'sort_order'       => 3,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'slug'             => 'onoy',
                'name'             => 'Coach Onoy',
                'short_name'       => 'ONOY',
                'subtitle'         => null,
                'is_certified'     => false,
                'specialties'      => json_encode(['Body recomposition', 'Muscle gain', 'Fat loss', 'Maintenance']),
                'session_packages' => json_encode([
                    ['sessions' => 6,  'bonus_sessions' => 0, 'price' => 600000],
                    ['sessions' => 12, 'bonus_sessions' => 1, 'price' => 1200000],
                    ['sessions' => 18, 'bonus_sessions' => 2, 'price' => 1800000],
                ]),
                'is_active'        => true,
                'sort_order'       => 4,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
        ]);

        Schema::table('members', function (Blueprint $table) {
            $table->foreignId('personal_trainer_id')->nullable()->after('plan_id')->constrained('personal_trainers')->nullOnDelete();
            $table->unsignedSmallInteger('pt_sessions')->nullable()->after('personal_trainer_id');
            $table->unsignedSmallInteger('pt_bonus_sessions')->default(0)->after('pt_sessions');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('personal_trainer_id')->nullable()->after('plan_id')->constrained('personal_trainers')->nullOnDelete();
            $table->unsignedSmallInteger('pt_sessions')->nullable()->after('personal_trainer_id');
            $table->unsignedSmallInteger('pt_bonus_sessions')->default(0)->after('pt_sessions');
            $table->unsignedInteger('pt_amount')->default(0)->after('registration_fee');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('personal_trainer_id');
            $table->dropColumn(['pt_sessions', 'pt_bonus_sessions', 'pt_amount']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('personal_trainer_id');
            $table->dropColumn(['pt_sessions', 'pt_bonus_sessions']);
        });

        Schema::dropIfExists('personal_trainers');
    }
};
