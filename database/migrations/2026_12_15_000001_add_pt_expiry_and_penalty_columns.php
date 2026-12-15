<?php

use App\Models\PersonalTrainer;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->date('pt_started_at')->nullable()->after('pt_sessions_used');
            $table->date('pt_expires_at')->nullable()->after('pt_started_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedSmallInteger('pt_expiry_days')->nullable()->after('pt_bonus_sessions');
            $table->unsignedInteger('pt_penalty_amount')->default(0)->after('pt_amount');
        });

        // Isi default expiry_days pada semua paket PT yang sudah ada (6->21, 12->42, 18->63 hari)
        $trainers = DB::table('personal_trainers')->get();
        foreach ($trainers as $trainer) {
            $packages = json_decode((string) $trainer->session_packages, true);
            if (!is_array($packages)) {
                continue;
            }

            $updated = array_map(function ($pkg) {
                $sessions = (int) ($pkg['sessions'] ?? 0);
                if (!isset($pkg['expiry_days']) || (int) $pkg['expiry_days'] <= 0) {
                    $pkg['expiry_days'] = PersonalTrainer::defaultExpiryDaysForSessions($sessions);
                }

                return $pkg;
            }, $packages);

            DB::table('personal_trainers')
                ->where('id', $trainer->id)
                ->update(['session_packages' => json_encode($updated)]);
        }

        // Backfill masa aktif PT pada member yang sudah memiliki PT
        $membersWithPt = DB::table('members')
            ->whereNotNull('personal_trainer_id')
            ->whereNotNull('pt_sessions')
            ->whereNull('pt_expires_at')
            ->get(['id', 'pt_sessions', 'start_date']);

        foreach ($membersWithPt as $m) {
            $start = $m->start_date ? Carbon::parse($m->start_date) : today();
            $days = PersonalTrainer::defaultExpiryDaysForSessions((int) $m->pt_sessions);
            DB::table('members')
                ->where('id', $m->id)
                ->update([
                    'pt_started_at' => $start->toDateString(),
                    'pt_expires_at' => $start->copy()->addDays($days)->toDateString(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['pt_expiry_days', 'pt_penalty_amount']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['pt_started_at', 'pt_expires_at']);
        });
    }
};
