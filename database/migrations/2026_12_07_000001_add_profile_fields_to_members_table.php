<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'gender')) {
                $table->enum('gender', ['male', 'female'])->nullable()->after('birth_date');
            }
            if (!Schema::hasColumn('members', 'height_cm')) {
                $table->decimal('height_cm', 5, 1)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('members', 'weight_kg')) {
                $table->decimal('weight_kg', 5, 1)->nullable()->after('height_cm');
            }
            if (!Schema::hasColumn('members', 'fitness_level')) {
                $table->enum('fitness_level', ['beginner', 'intermediate', 'advanced'])->nullable()->after('weight_kg');
            }
            if (!Schema::hasColumn('members', 'fitness_goal')) {
                $table->text('fitness_goal')->nullable()->after('fitness_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $columns = array_filter(
                ['gender', 'height_cm', 'weight_kg', 'fitness_level', 'fitness_goal'],
                fn (string $column) => Schema::hasColumn('members', $column)
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
