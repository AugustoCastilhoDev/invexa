<?php

namespace App\Console\Commands;

use App\Mail\InvoiceAvailableMail;
use App\Models\BillingInvoice;
use App\Models\Company;
use App\Services\Billing\BillingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class BillingRenewals extends Command
{
    protected $signature   = 'invexa:billing-renewals';
    protected $description = 'Gera na Cora as cobranças de renovação dos planos que vencem nos próximos dias e envia por e-mail.';

    public function handle(BillingService $billing): void
    {
        $companies = Company::whereNotNull('billing_plan')
            ->where('auto_renew', true)
            ->where('plan_manual', false)
            ->whereNotNull('plan_expires_at')
            ->where('plan_expires_at', '<=', now()->addDays(BillingService::RENEWAL_DAYS_BEFORE)->endOfDay())
            ->get();

        foreach ($companies as $company) {
            // Já existe cobrança em aberto ou paga para este ciclo?
            $exists = $company->billingInvoices()
                ->whereIn('status', ['open', 'late', 'paid'])
                ->where('created_at', '>=', $company->plan_expires_at->copy()->subDays(BillingService::RENEWAL_DAYS_BEFORE + 2))
                ->exists();
            if ($exists) {
                continue;
            }

            $document = $company->billingInvoices()->where('status', 'paid')->value('document')
                ?? preg_replace('/\D/', '', (string) $company->cnpj);

            if (! BillingService::isValidDocument($document)) {
                $this->warn("Empresa #{$company->id}: sem CPF/CNPJ válido para renovação.");
                continue;
            }

            try {
                $invoice = $billing->createInvoice(
                    $company,
                    $company->billing_plan,
                    $company->billing_period,
                    $document,
                    isRenewal: true,
                    dueDate: $company->plan_expires_at,
                );
                $this->notify($company, $invoice);
                $this->line("Empresa #{$company->id}: renovação gerada (fatura #{$invoice->id}).");
            } catch (Throwable $e) {
                $this->error("Empresa #{$company->id}: " . $e->getMessage());
            }
        }

        $this->info('Renovações processadas.');
    }

    private function notify(Company $company, BillingInvoice $invoice): void
    {
        $admin = $company->users()->where('role', 'admin')->first();
        if ($admin) {
            Mail::to($admin->email)->send(new InvoiceAvailableMail($invoice));
        }
    }
}
