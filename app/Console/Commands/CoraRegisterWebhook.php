<?php

namespace App\Console\Commands;

use App\Services\Billing\CoraClient;
use Illuminate\Console\Command;

class CoraRegisterWebhook extends Command
{
    protected $signature   = 'cora:webhook {--list : Apenas lista os endpoints cadastrados}';
    protected $description = 'Cadastra na Cora o endpoint de notificação de pagamento (invoice.paid).';

    public function handle(CoraClient $cora): int
    {
        if ($this->option('list')) {
            $this->line(json_encode($cora->listWebhooks(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        $token = config('services.cora.webhook_token');
        if (! $token) {
            $this->error('Defina CORA_WEBHOOK_TOKEN no .env antes de cadastrar o webhook.');
            return self::FAILURE;
        }

        $url = route('cora.webhook', ['token' => $token]);

        foreach (['paid', 'canceled'] as $trigger) {
            $result = $cora->registerWebhook($url, 'invoice', $trigger);
            $this->info("invoice.{$trigger} cadastrado: " . ($result['id'] ?? json_encode($result)));
        }

        return self::SUCCESS;
    }
}
