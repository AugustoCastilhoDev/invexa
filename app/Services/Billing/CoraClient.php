<?php

namespace App\Services\Billing;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cliente da API da Cora (Integração Direta, autenticação mTLS).
 * Docs: https://developers.cora.com.br
 */
class CoraClient
{
    private string $env;

    public function __construct()
    {
        $this->env = config('services.cora.environment', 'stage') === 'production' ? 'production' : 'stage';
    }

    public function isConfigured(): bool
    {
        return filled(config('services.cora.client_id'))
            && is_file((string) config('services.cora.certificate'))
            && is_file((string) config('services.cora.private_key'));
    }

    /**
     * Emite boleto registrado com QR Code Pix.
     *
     * @param  array{name:string,document:string,email?:string|null}  $customer
     */
    public function createInvoice(string $code, array $customer, string $serviceName, int $amountCents, string $dueDate, ?string $idempotencyKey = null): array
    {
        $document = preg_replace('/\D/', '', $customer['document']);

        $customerPayload = [
            'name'     => Str::limit($customer['name'], 250, ''),
            'document' => [
                'identity' => $document,
                'type'     => strlen($document) === 11 ? 'CPF' : 'CNPJ',
            ],
        ];
        if (! empty($customer['email'])) {
            $customerPayload['email'] = $customer['email'];
        }

        $payload = [
            'code'          => $code,
            'customer'      => $customerPayload,
            'services'      => [[
                'name'   => Str::limit($serviceName, 250, ''),
                'amount' => $amountCents,
            ]],
            'payment_terms' => ['due_date' => $dueDate],
            'payment_forms' => ['BANK_SLIP', 'PIX'],
        ];

        return $this->call('POST', '/v2/invoices/', $payload, $idempotencyKey ?? (string) Str::uuid())
            ->throw()
            ->json();
    }

    public function getInvoice(string $invoiceId): array
    {
        return $this->call('GET', '/v2/invoices/' . $invoiceId)->throw()->json();
    }

    /** Cancela um boleto em aberto. Retorna false se ele já não puder ser cancelado (pago, já cancelado...). */
    public function cancelInvoice(string $invoiceId): bool
    {
        $response = $this->call('DELETE', '/v2/invoices/' . $invoiceId);

        if ($response->status() === 422) {
            return false;
        }

        $response->throw();

        return true;
    }

    /** Simula o pagamento de uma fatura. Só existe no ambiente de teste (stage) da Cora. */
    public function simulatePaymentInStage(string $invoiceId): array
    {
        if ($this->env !== 'stage') {
            throw new RuntimeException('Simulação de pagamento disponível apenas no ambiente stage.');
        }

        return $this->call('POST', '/v2/invoices/pay', ['id' => $invoiceId], (string) Str::uuid())
            ->throw()
            ->json();
    }

    public function registerWebhook(string $url, string $resource = 'invoice', string $trigger = 'paid'): array
    {
        return $this->call('POST', '/endpoints/', [
            'url'      => $url,
            'resource' => $resource,
            'trigger'  => $trigger,
        ], (string) Str::uuid())->throw()->json();
    }

    public function listWebhooks(): array
    {
        return $this->call('GET', '/endpoints/')->throw()->json() ?? [];
    }

    // ── Internos ─────────────────────────────────────────────────────────────

    private function baseUrl(): string
    {
        return config('services.cora.base_urls.' . $this->env);
    }

    private function mtlsOptions(): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Integração com a Cora não configurada (CORA_CLIENT_ID / certificado / chave privada).');
        }

        return [
            'cert'    => config('services.cora.certificate'),
            'ssl_key' => config('services.cora.private_key'),
        ];
    }

    private function token(): string
    {
        $cacheKey = 'cora_token_' . $this->env;

        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $response = Http::withOptions($this->mtlsOptions())
            ->asForm()
            ->timeout(20)
            ->post($this->baseUrl() . '/token', [
                'grant_type' => 'client_credentials',
                'client_id'  => config('services.cora.client_id'),
            ])
            ->throw()
            ->json();

        $token = $response['access_token'] ?? null;
        if (! $token) {
            throw new RuntimeException('Cora não retornou access_token.');
        }

        // Renova com folga antes de expirar
        $ttl = max(60, (int) ($response['expires_in'] ?? 3600) - 300);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    /** Envia a requisição; se o token tiver expirado (401), gera outro e tenta mais uma vez. */
    private function call(string $method, string $path, ?array $json = null, ?string $idempotencyKey = null): Response
    {
        $options = $json !== null ? ['json' => $json] : [];

        $response = $this->pending($idempotencyKey)->send($method, $path, $options);

        if ($response->status() === 401) {
            Cache::forget('cora_token_' . $this->env);
            $response = $this->pending($idempotencyKey)->send($method, $path, $options);
        }

        return $response;
    }

    private function pending(?string $idempotencyKey = null): PendingRequest
    {
        $request = Http::withOptions($this->mtlsOptions())
            ->baseUrl($this->baseUrl())
            ->withToken($this->token())
            ->acceptJson()
            ->timeout(30);

        if ($idempotencyKey) {
            $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        return $request;
    }
}
