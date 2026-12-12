<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('payments', 'member_confirmed_at')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->timestamp('member_confirmed_at')->nullable()->after('proof_uploaded_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payments', 'member_confirmed_at')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('member_confirmed_at');
            });
        }
    }
};
