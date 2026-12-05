<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sheet_sync_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('sheet_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('direction'); // system_to_sheet, sheet_to_system, two_way, webhook
            $table->string('action');    // pull, push, sync, upsert, delete, test
            $table->string('status');    // success, failed, skipped
            $table->unsignedInteger('processed_count')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('deleted_count')->default(0);
            $table->text('message')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sheet_sync_logs');
        Schema::dropIfExists('sheet_sync_settings');
    }
};
