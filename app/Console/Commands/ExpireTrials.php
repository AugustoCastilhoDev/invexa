<?php

namespace App\Console\Commands;

use App\Mail\TrialExpiredMail;
use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Trial encerrado: o bloqueio em si é feito pelo middleware (Company::isAccessible),
 * que nega acesso a empresas free sem trial vigente. Aqui só avisamos o cliente,
 * uma única vez, oferecendo os planos. A data do trial é mantida (histórico).
 */
class ExpireTrials extends Command
{
    protected $signature   = 'invexa:expire-trials';
    protected $description = 'Envia o e-mail de "teste grátis encerrado" (uma vez) para empresas sem assinatura.';

    /** Não dispara para trials que venceram há mais tempo que isso (evita envios retroativos). */
    private const MAX_DAYS_LATE = 7;

    public function handle(): void
    {
        $companies = Company::where('plan', 'free')
            ->where('plan_manual', false)
            ->whereNull('billing_plan')
            ->where('active', true)
            ->whereNull('trial_expired_notified_at')
            ->where('trial_ends_at', '<', now())
            ->where('trial_ends_at', '>=', now()->subDays(self::MAX_DAYS_LATE))
            ->get();

        $sent = 0;
        foreach ($companies as $company) {
            $admins = User::where('company_id', $company->id)
                ->where('role', 'admin')
                ->where('active', true)
                ->get();

            foreach ($admins as $user) {
                Mail::to($user->email)->queue(new TrialExpiredMail($user));
                $this->line("Trial encerrado: e-mail para {$user->email} ({$company->name})");
                $sent++;
            }

            $company->update(['trial_expired_notified_at' => now()]);
        }

        $this->info("{$companies->count()} empresa(s) com trial encerrado; {$sent} e-mail(s) enfileirado(s).");
    }
}
