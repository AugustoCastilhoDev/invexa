<?php

namespace App\Mail;

use App\Models\BillingInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceAvailableMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly BillingInvoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sua fatura Invexa vence em ' . $this->invoice->due_date->format('d/m/Y'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invoice-available');
    }
}
