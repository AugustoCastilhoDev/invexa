<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('trial_expired_notified_at')->nullable()->after('trial_ends_at');
        });

        // Empresas free cujo trial foi zerado pela rotina antiga: restaura a data
        // real de término (cadastro + 14 dias) e marca como já notificadas, para
        // não dispararem o e-mail de "trial encerrado" retroativamente.
        DB::table('companies')
            ->whereNull('trial_ends_at')
            ->where('plan', 'free')
            ->where('plan_manual', false)
            ->whereNull('billing_plan')
            ->update([
                'trial_ends_at'             => DB::raw('DATE_ADD(created_at, INTERVAL 14 DAY)'),
                'trial_expired_notified_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('trial_expired_notified_at');
        });
    }
};
