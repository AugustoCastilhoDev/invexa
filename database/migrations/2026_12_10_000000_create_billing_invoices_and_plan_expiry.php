<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Validade do plano pago via Cora (null = sem plano pago ou plano manual).
            // A coluna já existia (migration de 2026_05_19), mas sem uso.
            if (! Schema::hasColumn('companies', 'plan_expires_at')) {
                $table->timestamp('plan_expires_at')->nullable()->after('plan_manual');
            }
            // Chave do plano contratado (pro_launch, pro, business) e período (monthly, annual)
            $table->string('billing_plan', 30)->nullable()->after('plan_manual');
            $table->string('billing_period', 10)->nullable()->after('billing_plan');
            // false quando o cliente cancela: não gera novas cobranças de renovação
            $table->boolean('auto_renew')->default(true)->after('billing_period');
        });

        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20)->default('cora');
            $table->string('provider_id', 64)->nullable()->unique(); // inv_...
            $table->uuid('idempotency_key')->unique();
            $table->string('plan_key', 30);   // pro_launch, pro, business
            $table->string('period', 10);     // monthly, annual
            $table->unsignedInteger('amount'); // centavos
            $table->string('status', 20)->default('pending'); // pending, open, paid, late, cancelled, failed
            $table->date('due_date');
            $table->string('document', 14);
            $table->text('pix_emv')->nullable();
            $table->string('digitable_line', 80)->nullable();
            $table->string('boleto_url', 500)->nullable();
            $table->boolean('is_renewal')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('paid_amount')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_invoices');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['billing_plan', 'billing_period', 'auto_renew']);
        });
    }
};
