<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';

    public function billingInvoices()
    {
        return $this->hasMany(BillingInvoice::class)->orderByDesc('id');
    }

    /** Duração do teste grátis (anunciada na landing page). */
    public const TRIAL_DAYS = 14;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'cnpj', 'address',
        'plan', 'plan_manual', 'plan_expires_at', 'billing_plan', 'billing_period', 'auto_renew',
        'active', 'trial_ends_at', 'trial_expired_notified_at', 'logo',
        'asaas_api_key', 'asaas_environment', 'asaas_wallet_id',
        'onboarding_completed',
        // Fiscal
        'focusnfe_token', 'ambiente_nfe', 'inscricao_estadual',
        'inscricao_municipal', 'regime_tributario',
        'serie_nfe', 'proximo_numero_nfe', 'csc_token', 'csc_id',
    ];

    protected $casts = [
        'active'               => 'boolean',
        'plan_manual'          => 'boolean',
        'plan_expires_at'      => 'datetime',
        'auto_renew'           => 'boolean',
        'trial_ends_at'        => 'datetime',
        'trial_expired_notified_at' => 'datetime',
        'onboarding_completed' => 'boolean',
        'proximo_numero_nfe'   => 'integer',
        'focusnfe_token'       => 'encrypted',
        'csc_token'            => 'encrypted',
    ];

    // ── Fiscal helpers ────────────────────────────────────────────────────────

    public function hasFiscalConfigured(): bool
    {
        return ! empty($this->focusnfe_token);
    }

    public function isProducaoNFe(): bool
    {
        return $this->ambiente_nfe === 'producao';
    }

    public const REGIMES_TRIBUTARIOS = [
        '1' => 'Simples Nacional',
        '2' => 'Simples Nacional — Excesso de Sublimite',
        '3' => 'Regime Normal (Lucro Presumido / Lucro Real)',
    ];

    // ── Asaas ─────────────────────────────────────────────────────────────────

    public function hasAsaasConfigured(): bool
    {
        return config('features.pix_enabled') && ! empty($this->asaas_api_key);
    }

    // ── Slug único ────────────────────────────────────────────────────────────
    public static function generateSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    // ── Relacionamentos ───────────────────────────────────────────────────────
    public function users()      { return $this->hasMany(User::class); }
    public function products()   { return $this->hasMany(Product::class); }
    public function customers()  { return $this->hasMany(Customer::class); }
    public function suppliers()  { return $this->hasMany(Supplier::class); }
    public function sales()      { return $this->hasMany(Sale::class); }

    // ── Trial / Acesso ────────────────────────────────────────────────────────
    public function isOnTrial(): bool
    {
        if (in_array($this->plan, ['pro', 'business'])) return false;
        if ($this->hasActiveSubscription()) return false;
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    public function trialDaysLeft(): int
    {
        if (! $this->isOnTrial()) return 0;
        return (int) now()->diffInDays($this->trial_ends_at);
    }

    public function isActive(): bool { return $this->active; }

    /** Plano pago (via Cora) vigente, incluindo os dias de tolerância após o vencimento. */
    public function hasActiveSubscription(): bool
    {
        return $this->billing_plan !== null
            && $this->plan_expires_at !== null
            && $this->plan_expires_at->copy()->addDays(\App\Services\Billing\BillingService::GRACE_DAYS)->isFuture();
    }

    /** Venceu, mas ainda está nos dias de tolerância. */
    public function isPaymentOverdue(): bool
    {
        return $this->hasActiveSubscription() && $this->plan_expires_at->isPast();
    }

    public function isAccessible(): bool
    {
        if (in_array($this->plan, ['pro', 'business'])) return true;
        if ($this->isOnTrial()) return true;
        if ($this->hasActiveSubscription()) return true;
        return false;
    }

    /**
     * Rebaixa para free, exceto quando o plano foi definido manualmente
     * pelo Super Admin (cortesia, parceria, pagamento por fora etc.).
     */
    public function downgradeToFree(): void
    {
        if ($this->plan_manual) return;
        $this->update([
            'plan'            => 'free',
            'plan_expires_at' => null,
            'billing_plan'    => null,
            'billing_period'  => null,
        ]);
    }

    // ── Limites por plano ─────────────────────────────────────────────────────
    public function planLimits(): array
    {
        if ($this->isOnTrial()) {
            return [
                'products'        => PHP_INT_MAX,
                'customers'       => PHP_INT_MAX,
                'suppliers'       => PHP_INT_MAX,
                'users'           => PHP_INT_MAX,
                'purchase_orders' => PHP_INT_MAX,
            ];
        }

        return match ($this->plan) {
            'pro'      => ['products' => 500,         'customers' => 1000,         'suppliers' => 100,         'users' => 10,          'purchase_orders' => 200],
            'business' => ['products' => PHP_INT_MAX, 'customers' => PHP_INT_MAX,  'suppliers' => PHP_INT_MAX, 'users' => PHP_INT_MAX, 'purchase_orders' => PHP_INT_MAX],
            default    => ['products' => 50,          'customers' => 100,          'suppliers' => 10,          'users' => 2,           'purchase_orders' => 20],
        };
    }

    public function limit(string $resource): int { return $this->planLimits()[$resource] ?? 0; }

    public function canAdd(string $resource): bool
    {
        $limit = $this->limit($resource);
        if ($limit === PHP_INT_MAX) return true;
        return match ($resource) {
            'products'        => $this->products()->count() < $limit,
            'customers'       => $this->customers()->count() < $limit,
            'suppliers'       => $this->suppliers()->count() < $limit,
            'users'           => $this->users()->count() < $limit,
            'purchase_orders' => PurchaseOrder::where('company_id', $this->id)->count() < $limit,
            default           => false,
        };
    }

    /** @deprecated Use canAdd('users') */
    public function canAddUser(): bool { return $this->canAdd('users'); }

    public function usagePercent(string $resource): int
    {
        $limit = $this->limit($resource);
        if ($limit === PHP_INT_MAX) return 0;
        $used = match ($resource) {
            'products'        => $this->products()->count(),
            'customers'       => $this->customers()->count(),
            'suppliers'       => $this->suppliers()->count(),
            'users'           => $this->users()->count(),
            'purchase_orders' => PurchaseOrder::where('company_id', $this->id)->count(),
            default           => 0,
        };
        return (int) min(100, round($used / $limit * 100));
    }
}
