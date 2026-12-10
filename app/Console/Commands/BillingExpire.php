<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Billing\BillingService;
use Illuminate\Console\Command;
use Throwable;

class BillingExpire extends Command
{
    protected $signature   = 'invexa:billing-expire';
    protected $description = 'Confere na Cora as faturas em aberto e rebaixa para free os planos vencidos além da tolerância.';

    public function handle(BillingService $billing): void
    {
        // 1) Reserva para webhooks perdidos: consulta faturas em aberto
        \App\Models\BillingInvoice::whereIn('status', ['open', 'late'])
            ->whereNotNull('provider_id')
            ->where('created_at', '>=', now()->subDays(60))
            ->each(function ($invoice) use ($billing) {
                try {
                    $billing->refresh($invoice);
                } catch (Throwable $e) {
                    $this->warn("Fatura #{$invoice->id}: " . $e->getMessage());
                }
            });

        // 2) Rebaixa os vencidos (o downgradeToFree respeita plano manual)
        $expired = Company::whereNotNull('billing_plan')
            ->where('plan_expires_at', '<', now()->subDays(BillingService::GRACE_DAYS))
            ->get();

        foreach ($expired as $company) {
            $planKey   = $company->billing_plan;
            $expiresAt = $company->plan_expires_at->copy();
            $cancelled = ! $company->auto_renew;

            $company->downgradeToFree();
            if ($company->fresh()->plan !== 'free') {
                continue; // plano manual: não rebaixa
            }

            $this->line("Empresa #{$company->id}: plano vencido, rebaixada para free.");

            try {
                BillingReminders::notify($company->fresh(), 'suspended', $planKey, $expiresAt, $cancelled);
            } catch (Throwable $e) {
                $this->warn("Empresa #{$company->id}: aviso de suspensão não enviado: " . $e->getMessage());
            }
        }

        $this->info($expired->count() . ' plano(s) vencido(s).');
    }
}
