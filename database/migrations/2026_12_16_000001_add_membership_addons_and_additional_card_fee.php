<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_addons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('membership_addons')->insert([
            'code'        => 'additional_new_card',
            'name'        => 'Additional New Card',
            'description' => 'Denda jika kartu member yang digunakan untuk perpanjang member hilang',
            'price'       => 25000,
            'is_active'   => true,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('additional_card_fee')->default(0)->after('registration_fee');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('additional_card_fee');
        });

        Schema::dropIfExists('membership_addons');
    }
};
