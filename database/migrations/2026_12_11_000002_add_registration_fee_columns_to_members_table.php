<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'requires_registration_fee')) {
                $table->boolean('requires_registration_fee')->default(false)->after('payment_status');
            }
            if (!Schema::hasColumn('members', 'registration_fee_paid_at')) {
                $table->timestamp('registration_fee_paid_at')->nullable()->after('requires_registration_fee');
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['requires_registration_fee', 'registration_fee_paid_at'],
                fn ($c) => Schema::hasColumn('members', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
