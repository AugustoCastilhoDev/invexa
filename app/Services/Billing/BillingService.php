<?php

namespace App\Services\Billing;

use App\Mail\SubscriptionConfirmedMail;
use App\Models\BillingInvoice;
use App\Models\Company;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Regras de cobrança das assinaturas do Invexa (via Cora: boleto + Pix).
 *
 * Fluxo: cria fatura → cliente paga → webhook/consulta marca como paga →
 * plano ativado até plan_expires_at. Renovações são geradas por
 * invexa:billing-renewals e o rebaixamento por invexa:billing-expire.
 */
class BillingService
{
    /** Dias de tolerância após o vencimento antes de voltar para o free. */
    public const GRACE_DAYS = 3;

    /** Com quantos dias de antecedência a fatura de renovação é gerada. */
    public const RENEWAL_DAYS_BEFORE = 5;

    public function __construct(private CoraClient $cora) {}

    public static function amountFor(string $planKey, string $period): ?int
    {
        $amount = config("plans.{$planKey}.{$period}");

        return is_numeric($amount) && $amount > 0 ? (int) $amount : null;
    }

    /**
     * Cria (ou reaproveita) uma fatura em aberto para o plano/período.
     */
    public function createInvoice(Company $company, string $planKey, string $period, string $document, bool $isRenewal = false, ?Carbon $dueDate = null): BillingInvoice
    {
        $amount = self::amountFor($planKey, $period);
        if (! $amount) {
            throw new \InvalidArgumentException("Plano/período inválido: {$planKey}/{$period}");
        }

        $document = preg_replace('/\D/', '', $document);
        $dueDate  = ($dueDate && $dueDate->isFuture()) ? $dueDate->copy()->startOfDay() : now()->addDays(3)->startOfDay();

        // Reaproveita fatura aberta, com o mesmo valor, ainda não vencida
        $existing = $company->billingInvoices()
            ->whereIn('status', ['open'])
            ->where('plan_key', $planKey)
            ->where('period', $period)
            ->where('amount', $amount)
            ->where('document', $document)
            ->whereDate('due_date', '>=', today())
            ->latest()
            ->first();

        if ($existing) {
            return $existing;
        }

        $invoice = $company->billingInvoices()->create([
            'provider'        => 'cora',
            'idempotency_key' => (string) Str::uuid(),
            'plan_key'        => $planKey,
            'period'          => $period,
            'amount'          => $amount,
            'status'          => 'pending',
            'due_date'        => $dueDate,
            'document'        => $document,
            'is_renewal'      => $isRenewal,
        ]);

        $serviceName = sprintf(
            'Invexa %s - %s',
            config("plans.{$planKey}.label", ucfirst($planKey)),
            $period === 'annual' ? 'Anual' : 'Mensal'
        );

        try {
            $data = $this->cora->createInvoice(
                code: 'invexa-' . $invoice->id,
                customer: [
                    'name'     => $company->name,
                    'document' => $document,
                    'email'    => $company->email ?: $company->users()->where('role', 'admin')->value('email'),
                ],
                serviceName: $serviceName,
                amountCents: $amount,
                dueDate: $dueDate->format('Y-m-d'),
                idempotencyKey: $invoice->idempotency_key,
            );
        } catch (Throwable $e) {
            $invoice->update(['status' => 'failed']);
            Log::error('[Cora] Falha ao emitir fatura #' . $invoice->id . ': ' . $e->getMessage());
            throw $e;
        }

        $this->fillFromCora($invoice, $data);

        return $invoice->fresh();
    }

    /**
     * Consulta a fatura na Cora e atualiza o status local (ativa o plano se paga).
     */
    public function refresh(BillingInvoice $invoice): BillingInvoice
    {
        if (! $invoice->provider_id || $invoice->isPaid() || $invoice->status === 'cancelled') {
            return $invoice;
        }

        $data = $this->cora->getInvoice($invoice->provider_id);
        $this->fillFromCora($invoice, $data);

        return $invoice->fresh();
    }

    /**
     * Cancela na Cora as faturas em aberto da empresa (exceto a informada).
     */
    public function cancelOpenInvoices(Company $company, ?int $exceptId = null, bool $onlyRenewals = false): void
    {
        $company->billingInvoices()
            ->whereIn('status', ['open', 'late'])
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->when($onlyRenewals, fn ($q) => $q->where('is_renewal', true))
            ->get()
            ->each(function (BillingInvoice $inv) {
                try {
                    if ($inv->provider_id) {
                        $this->cora->cancelInvoice($inv->provider_id);
                    }
                    $inv->update(['status' => 'cancelled']);
                } catch (Throwable $e) {
                    Log::warning('[Cora] Não foi possível cancelar a fatura #' . $inv->id . ': ' . $e->getMessage());
                }
            });
    }

    /**
     * Marca a fatura como paga e ativa/estende o plano. Idempotente.
     */
    public function markPaid(BillingInvoice $invoice, ?int $paidAmount = null): void
    {
        $activated = DB::transaction(function () use ($invoice, $paidAmount) {
            $invoice = BillingInvoice::lockForUpdate()->find($invoice->id);
            if (! $invoice || $invoice->isPaid()) {
                return null;
            }

            $invoice->update([
                'status'      => 'paid',
                'paid_at'     => now(),
                'paid_amount' => $paidAmount ?? $invoice->amount,
            ]);

            $company = Company::lockForUpdate()->find($invoice->company_id);

            // Mesmo plano ainda vigente → soma a partir da validade atual; senão, a partir de hoje
            $samePlanActive = $company->billing_plan === $invoice->plan_key
                && $company->billing_period === $invoice->period
                && $company->plan_expires_at?->isFuture();

            $base      = $samePlanActive ? $company->plan_expires_at->copy() : now();
            $expiresAt = $invoice->period === 'annual' ? $base->addYear() : $base->addMonth();

            $company->update([
                'plan'            => config("plans.{$invoice->plan_key}.plan", 'pro'),
                'plan_manual'     => false,
                'plan_expires_at' => $expiresAt,
                'billing_plan'    => $invoice->plan_key,
                'billing_period'  => $invoice->period,
                'auto_renew'      => true,
                'trial_ends_at'   => null,
            ]);

            return $company;
        });

        if (! $activated) {
            return;
        }

        Log::info('[Billing] Fatura #' . $invoice->id . ' paga → empresa #' . $activated->id . ' no plano ' . $activated->plan . ' até ' . $activated->plan_expires_at->format('d/m/Y'));

        // Outras cobranças em aberto (ex.: gerou Pro e depois Business) não fazem mais sentido
        $this->cancelOpenInvoices($activated, $invoice->id);

        try {
            $admin = $activated->users()->where('role', 'admin')->first();
            if ($admin) {
                Mail::to($admin->email)->send(new SubscriptionConfirmedMail($activated, $activated->plan));
            }
        } catch (Throwable $e) {
            Log::warning('[Billing] E-mail de confirmação não enviado: ' . $e->getMessage());
        }
    }

    private function fillFromCora(BillingInvoice $invoice, array $data): void
    {
        $status = match (strtoupper($data['status'] ?? '')) {
            'PAID'                 => 'paid',
            'LATE'                 => 'late',
            'CANCELLED', 'CANCELED' => 'cancelled',
            default                => 'open',
        };

        $invoice->update(array_filter([
            'provider_id'    => $data['id'] ?? $invoice->provider_id,
            'pix_emv'        => data_get($data, 'pix.emv') ?? $invoice->pix_emv,
            'digitable_line' => data_get($data, 'payment_options.bank_slip.digitable') ?? $invoice->digitable_line,
            'boleto_url'     => data_get($data, 'payment_options.bank_slip.url') ?? $invoice->boleto_url,
            'status'         => $status === 'paid' ? null : $status, // 'paid' só via markPaid
        ], fn ($v) => $v !== null));

        if ($status === 'paid') {
            $paid = data_get($data, 'total_paid');
            $this->markPaid($invoice, is_numeric($paid) ? (int) $paid : null);
        }
    }

    // ── Documento (CPF/CNPJ) ─────────────────────────────────────────────────

    public static function isValidDocument(?string $document): bool
    {
        $d = preg_replace('/\D/', '', (string) $document);

        return match (strlen($d)) {
            11      => self::isValidCpf($d),
            14      => self::isValidCnpj($d),
            default => false,
        };
    }

    private static function isValidCpf(string $c): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $c)) return false;
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) $sum += (int) $c[$i] * (($t + 1) - $i);
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $c[$t] !== $digit) return false;
        }
        return true;
    }

    private static function isValidCnpj(string $c): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $c)) return false;
        $weights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        for ($t = 12; $t < 14; $t++) {
            $sum = 0;
            $w   = array_slice($weights, 13 - $t);
            for ($i = 0; $i < $t; $i++) $sum += (int) $c[$i] * $w[$i];
            $digit = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);
            if ((int) $c[$t] !== $digit) return false;
        }
        return true;
    }
}
