<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('sheet_member_no')->nullable()->after('member_code')->index();
            $table->unsignedInteger('sheet_row')->nullable()->after('sheet_member_no')->index();
            $table->timestamp('sheet_synced_at')->nullable()->after('sheet_row');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex(['sheet_member_no']);
            $table->dropIndex(['sheet_row']);
            $table->dropColumn(['sheet_member_no', 'sheet_row', 'sheet_synced_at']);
        });
    }
};
