<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingInvoice extends Model
{
    protected $fillable = [
        'company_id', 'provider', 'provider_id', 'idempotency_key',
        'plan_key', 'period', 'amount', 'status', 'due_date', 'document',
        'pix_emv', 'digitable_line', 'boleto_url', 'is_renewal',
        'paid_at', 'paid_amount',
    ];

    protected $casts = [
        'due_date'   => 'date',
        'paid_at'    => 'datetime',
        'is_renewal' => 'boolean',
        'amount'     => 'integer',
    ];

    public const OPEN_STATUSES = ['pending', 'open', 'late'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function planLabel(): string
    {
        return config("plans.{$this->plan_key}.label", ucfirst($this->plan_key));
    }

    public function periodLabel(): string
    {
        return $this->period === 'annual' ? 'Anual' : 'Mensal';
    }

    public function amountFormatted(): string
    {
        return 'R$ ' . number_format($this->amount / 100, 2, ',', '.');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'paid'      => 'Pago',
            'late'      => 'Vencido',
            'cancelled' => 'Cancelado',
            'failed'    => 'Falhou',
            default     => 'Aguardando pagamento',
        };
    }
}
