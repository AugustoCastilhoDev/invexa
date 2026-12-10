<?php

namespace App\Console\Commands;

use App\Mail\BillingReminderMail;
use App\Models\Company;
use App\Models\CompanyNotification;
use App\Services\Billing\BillingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Lembretes de assinatura paga (cada um enviado uma vez por ciclo):
 *  - due_today: vence hoje e a renovação não foi paga
 *  - last_day:  último dia da tolerância (acesso suspenso amanhã)
 *  - ending:    renovação cancelada; o plano termina em até 5 dias
 * O aviso de "suspenso" sai no invexa:billing-expire, no momento do rebaixamento.
 * Reaproveita a fatura em aberto — não cria nem cancela cobranças na Cora.
 */
class BillingReminders extends Command
{
    protected $signature   = 'invexa:billing-reminders';
    protected $description = 'Envia os lembretes de vencimento das assinaturas pagas.';

    public function handle(): void
    {
        $companies = Company::whereNotNull('billing_plan')
            ->whereNotNull('plan_expires_at')
            ->where('plan_manual', false)
            ->where('active', true)
            ->get();

        $sent = 0;
        foreach ($companies as $company) {
            $stage = $this->stageFor($company);
            if ($stage && self::notify($company, $stage)) {
                $sent++;
            }
        }

        $this->info("{$sent} lembrete(s) de cobrança enviado(s).");
    }

    private function stageFor(Company $company): ?string
    {
        $expires = $company->plan_expires_at;
        $today   = now()->toDateString();

        if (! $company->auto_renew) {
            return $expires->isFuture()
                && $expires->lte(now()->addDays(BillingService::RENEWAL_DAYS_BEFORE)->endOfDay())
                ? 'ending' : null;
        }

        if ($expires->toDateString() === $today) {
            return 'due_today';
        }

        if ($expires->copy()->addDays(BillingService::GRACE_DAYS - 1)->toDateString() === $today) {
            return 'last_day';
        }

        return null;
    }

    /**
     * Envia o aviso aos admins da empresa, uma única vez por ciclo (ref = data de vencimento).
     * Retorna true se enviou.
     */
    public static function notify(Company $company, string $stage, ?string $planKey = null, $expiresAt = null, bool $cancelled = false): bool
    {
        $planKey   ??= $company->billing_plan;
        $expiresAt ??= $company->plan_expires_at;

        if (! CompanyNotification::claim($company->id, "billing_{$stage}", $expiresAt->toDateString())) {
            return false;
        }

        $invoice = $company->billingInvoices()->whereIn('status', ['open', 'late'])->first();
        $label   = config("plans.{$planKey}.label", ucfirst((string) $company->plan));

        $admins = $company->users()->where('role', 'admin')->where('active', true)->get();
        foreach ($admins as $user) {
            Mail::to($user->email)->queue(new BillingReminderMail(
                $company, $stage, $label, $expiresAt->copy(), $invoice, $cancelled || ! $company->auto_renew,
            ));
        }

        return $admins->isNotEmpty();
    }
}
