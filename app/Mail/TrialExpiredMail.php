<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Teste grátis encerrado sem assinatura.
 * $winback = true: versão "volte para o Invexa", para trials que venceram há mais tempo.
 */
class TrialExpiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public bool $winback = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->winback
            ? 'Seus dados continuam no Invexa — volte quando quiser'
            : 'Seu teste grátis do Invexa terminou — escolha seu plano');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.trial-expired', with: [
            'plans'      => config('plans'),
            'upgradeUrl' => route('upgrade'),
        ]);
    }
}
