<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Services\Billing\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class SubscriptionController extends Controller
{
    public function __construct(private BillingService $billing) {}

    /**
     * Minha assinatura: plano, validade, faturas.
     */
    public function index(): View
    {
        $company  = auth()->user()->company;
        $invoices = $company->billingInvoices()->where('status', '!=', 'failed')->limit(24)->get();

        return view('subscription.index', compact('company', 'invoices'));
    }

    /**
     * Confirmação do plano escolhido + CPF/CNPJ para emitir a cobrança.
     */
    public function confirm(Request $request): View|RedirectResponse
    {
        $plan    = $request->query('plan', 'pro_launch');
        $billing = $request->query('billing', 'monthly');
        $amount  = BillingService::amountFor((string) $plan, (string) $billing);

        if (! $amount) {
            return redirect()->route('upgrade')->withErrors(['plan' => 'Plano ou período inválido.']);
        }

        $company = auth()->user()->company;

        return view('subscription.confirm', compact('company', 'plan', 'billing', 'amount'));
    }

    /**
     * Emite a cobrança (boleto + Pix) na Cora e leva para a página de pagamento.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan'     => ['required', 'in:pro,pro_launch,business'],
            'billing'  => ['required', 'in:monthly,annual'],
            'document' => ['required', 'string', function ($attr, $value, $fail) {
                if (! BillingService::isValidDocument($value)) {
                    $fail('Informe um CPF ou CNPJ válido.');
                }
            }],
        ], [], ['document' => 'CPF/CNPJ']);

        if (! BillingService::amountFor($validated['plan'], $validated['billing'])) {
            return back()->withErrors(['plan' => 'Plano ou período inválido. Tente novamente.']);
        }

        $company = auth()->user()->company;

        // Guarda o CNPJ na empresa se ainda não houver um
        $digits = preg_replace('/\D/', '', $validated['document']);
        if (strlen($digits) === 14 && empty($company->cnpj)) {
            $company->update(['cnpj' => $digits]);
        }

        try {
            $invoice = $this->billing->createInvoice($company, $validated['plan'], $validated['billing'], $digits);
        } catch (Throwable $e) {
            Log::error('[Billing] checkout empresa #' . $company->id . ': ' . $e->getMessage());

            return back()->withInput()->withErrors([
                'document' => 'Não foi possível gerar a cobrança agora. Tente novamente em instantes ou fale com o suporte.',
            ]);
        }

        return redirect()->route('subscription.invoice', $invoice);
    }

    /**
     * Página de pagamento: QR Code Pix, copia e cola e boleto.
     */
    public function invoice(BillingInvoice $invoice): View
    {
        $this->authorizeInvoice($invoice);

        return view('subscription.invoice', [
            'invoice' => $invoice,
            'company' => $invoice->company,
        ]);
    }

    /**
     * Status da fatura (polling da página de pagamento). Consulta a Cora no
     * máximo a cada 20s por fatura, como reserva caso o webhook atrase.
     */
    public function invoiceStatus(BillingInvoice $invoice): JsonResponse
    {
        $this->authorizeInvoice($invoice);

        if ($invoice->isOpen() && Cache::add('billing_refresh_' . $invoice->id, 1, 20)) {
            try {
                $invoice = $this->billing->refresh($invoice);
            } catch (Throwable $e) {
                Log::warning('[Billing] refresh fatura #' . $invoice->id . ': ' . $e->getMessage());
            }
        }

        return response()->json([
            'status' => $invoice->status,
            'paid'   => $invoice->isPaid(),
        ]);
    }

    /**
     * Cancela a renovação: o plano continua até a validade e não são geradas novas cobranças.
     */
    public function cancel(): RedirectResponse
    {
        $company = auth()->user()->company;
        $company->update(['auto_renew' => false]);

        // Cancela cobranças de renovação ainda não pagas
        $this->billing->cancelOpenInvoices($company, onlyRenewals: true);

        $until = $company->plan_expires_at?->format('d/m/Y');

        return redirect()->route('subscription.index')
            ->with('success', 'Renovação cancelada.' . ($until ? " Você continua com acesso até {$until}." : ''));
    }

    /**
     * Reativa a renovação automática da cobrança.
     */
    public function reactivate(): RedirectResponse
    {
        auth()->user()->company->update(['auto_renew' => true]);

        return redirect()->route('subscription.index')
            ->with('success', 'Renovação reativada. Enviaremos a cobrança alguns dias antes do vencimento.');
    }

    private function authorizeInvoice(BillingInvoice $invoice): void
    {
        abort_unless($invoice->company_id === auth()->user()->company_id, 404);
    }
}
