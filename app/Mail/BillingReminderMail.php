<?php

namespace App\Mail;

use App\Models\BillingInvoice;
use App\Models\Company;
use App\Services\Billing\BillingService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Avisos do ciclo de cobrança:
 *  - due_today: a fatura de renovação vence hoje e não foi paga
 *  - last_day:  último dia da tolerância; o acesso é suspenso amanhã
 *  - suspended: plano voltou para free por falta de pagamento (ou fim após cancelamento)
 *  - ending:    renovação desligada; o plano termina em alguns dias
 */
class BillingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public const STAGES = ['due_today', 'last_day', 'suspended', 'ending'];

    public function __construct(
        public Company $company,
        public string $stage,
        public string $planLabel,
        public Carbon $expiresAt,
        public ?BillingInvoice $invoice = null,
        public bool $cancelled = false,
    ) {}

    public function envelope(): Envelope
    {
        $date = $this->expiresAt->format('d/m/Y');

        return new Envelope(subject: match ($this->stage) {
            'due_today' => 'Sua fatura Invexa vence hoje',
            'last_day'  => 'Último dia: seu acesso ao Invexa será suspenso amanhã',
            'suspended' => $this->cancelled
                ? 'Seu plano Invexa terminou — seus dados continuam guardados'
                : 'Seu acesso ao Invexa foi suspenso — seus dados continuam guardados',
            'ending'    => "Seu plano Invexa termina em {$date}",
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.billing-reminder', with: [
            'suspendDate' => $this->expiresAt->copy()->addDays(BillingService::GRACE_DAYS),
            'actionUrl'   => $this->actionUrl(),
        ]);
    }

    private function actionUrl(): string
    {
        if ($this->invoice && $this->invoice->isOpen()) {
            return route('subscription.invoice', $this->invoice);
        }

        return $this->stage === 'ending' ? route('subscription.index') : route('upgrade');
    }
}
