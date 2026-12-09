<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marca empresas cujo plano foi definido manualmente pelo Super Admin.
     * Essas empresas não são rebaixadas para "free" pela sincronização com o Stripe
     * enquanto não houver uma assinatura ativa.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('plan_manual')->default(false)->after('plan');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('plan_manual');
        });
    }
};
