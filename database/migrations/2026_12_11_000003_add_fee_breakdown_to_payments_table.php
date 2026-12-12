<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'package_amount')) {
                $table->unsignedInteger('package_amount')->nullable()->after('plan_id');
            }
            if (!Schema::hasColumn('payments', 'registration_fee')) {
                $table->unsignedInteger('registration_fee')->default(0)->after('package_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['package_amount', 'registration_fee'],
                fn ($c) => Schema::hasColumn('payments', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
