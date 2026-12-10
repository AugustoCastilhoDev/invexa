<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notificações da Cora. A Cora envia um POST sem corpo, só com os headers
 * webhook-event-id / webhook-event-type / webhook-resource-id, e não assina
 * a requisição. Por isso: a URL tem um token secreto e o status da fatura é
 * sempre conferido direto na API da Cora antes de ativar qualquer plano.
 */
class CoraWebhookController extends Controller
{
    public function __invoke(Request $request, string $token, BillingService $billing): Response
    {
        $expected = (string) config('services.cora.webhook_token');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            return response('', 404);
        }

        $eventId    = (string) $request->header('webhook-event-id');
        $eventType  = (string) $request->header('webhook-event-type');
        $resourceId = (string) $request->header('webhook-resource-id');

        Log::info('[Cora webhook] ' . $eventType . ' ' . $resourceId . ' (' . $eventId . ')');

        if (! str_starts_with(strtolower($eventType), 'invoice.') || $resourceId === '') {
            return response('', 200);
        }

        // Evento já processado (a Cora pode reenviar)
        if ($eventId !== '' && Cache::has('cora_evt_' . $eventId)) {
            return response('', 200);
        }

        $invoice = BillingInvoice::where('provider_id', $resourceId)->first();
        if (! $invoice) {
            return response('', 200); // cobrança que não é de assinatura do Invexa
        }

        try {
            $billing->refresh($invoice);
        } catch (Throwable $e) {
            Log::error('[Cora webhook] erro ao consultar ' . $resourceId . ': ' . $e->getMessage());
            return response('', 500); // a Cora tenta novamente
        }

        if ($eventId !== '') {
            Cache::put('cora_evt_' . $eventId, 1, now()->addDays(7));
        }

        return response('', 200);
    }
}
