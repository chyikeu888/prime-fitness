<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->unsignedSmallInteger('pt_sessions_used')->default(0)->after('pt_bonus_sessions');
        });

        Schema::create('pt_session_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('personal_trainer_id')->nullable()->constrained('personal_trainers')->nullOnDelete();
            $table->unsignedSmallInteger('session_number');
            $table->timestamp('completed_at');
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_session_logs');

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('pt_sessions_used');
        });
    }
};
