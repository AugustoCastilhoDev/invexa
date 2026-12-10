<?php

namespace App\Console\Commands;

use App\Mail\TrialExpiredMail;
use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Campanha avulsa: convida de volta empresas cujo teste grátis já venceu sem assinatura.
 * Sem --send apenas lista os destinatários. Cada empresa recebe no máximo uma vez.
 */
class TrialWinback extends Command
{
    protected $signature   = 'invexa:trial-winback {--send : Envia de fato (sem isso, só lista)}';
    protected $description = 'Envia (uma vez) o e-mail "volte para o Invexa" para empresas com trial vencido sem plano.';

    public function handle(): void
    {
        $companies = Company::where('plan', 'free')
            ->where('plan_manual', false)
            ->whereNull('billing_plan')
            ->where('active', true)
            ->where('trial_ends_at', '<', now())
            ->orderBy('id')
            ->get();

        $send  = (bool) $this->option('send');
        $seen  = [];
        $count = 0;

        foreach ($companies as $company) {
            $key = "trial_winback_sent_{$company->id}";
            if (Cache::has($key)) {
                $this->line("— {$company->name}: já recebeu, pulando");
                continue;
            }

            $admins = User::where('company_id', $company->id)
                ->where('role', 'admin')->where('active', true)->get();

            foreach ($admins as $user) {
                $email = mb_strtolower($user->email);
                if (isset($seen[$email])) continue;
                $seen[$email] = true;

                if ($send) Mail::to($user->email)->queue(new TrialExpiredMail($user, winback: true));
                $this->line(($send ? 'Enviado' : 'Enviaria') . ": {$user->email} ({$company->name})");
                $count++;
            }

            if ($send) Cache::forever($key, now()->toDateTimeString());
        }

        $this->info($send ? "{$count} e-mail(s) enfileirado(s)." : "{$count} destinatário(s). Use --send para enviar.");
    }
}
