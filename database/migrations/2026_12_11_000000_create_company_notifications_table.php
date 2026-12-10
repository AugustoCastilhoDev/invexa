<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de avisos já enviados (um por empresa/tipo/referência), para que
 * e-mails automáticos não se repitam. Fica no banco porque o cache é limpo a cada deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('ref', 40)->default('');
            $table->timestamp('sent_at');
            $table->unique(['company_id', 'type', 'ref']);
        });

        // Campanha de reativação já enviada (marcada antes no cache)
        foreach (DB::table('companies')->pluck('id') as $id) {
            if ($sentAt = Cache::get("trial_winback_sent_{$id}")) {
                DB::table('company_notifications')->insertOrIgnore([
                    'company_id' => $id,
                    'type'       => 'trial_winback',
                    'ref'        => '',
                    'sent_at'    => $sentAt,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_notifications');
    }
};
