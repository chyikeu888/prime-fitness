<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('payments', 'plan_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('plan_id')->nullable()->after('member_id')->constrained('membership_plans')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payments', 'plan_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('plan_id');
            });
        }
    }
};
