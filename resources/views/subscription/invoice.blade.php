@extends('layouts.app')

@section('title', 'Pagamento da assinatura')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">

        {{-- Pago --}}
        <div id="paid-box" class="text-center py-5 {{ $invoice->isPaid() ? '' : 'd-none' }}">
            <div class="mb-4" style="width:80px;height:80px;border-radius:50%;margin:0 auto;background:rgba(34,197,94,.12);border:2px solid rgba(34,197,94,.3);display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-check-lg" style="font-size:2.2rem;color:#4ade80;"></i>
            </div>
            <h2 class="fw-bold mb-2" style="color:#f1f5f9;">Pagamento confirmado! 🎉</h2>
            <p style="color:rgba(226,232,240,.65);">Seu plano <strong style="color:#38BDF8;">{{ $invoice->planLabel() }}</strong> já está ativo.</p>
            <div class="d-flex justify-content-center gap-3 mt-4 flex-wrap">
                <a href="{{ route('dashboard') }}" class="btn btn-primary fw-semibold px-4" style="background:var(--brand-sky);border:none;">
                    <i class="bi bi-speedometer2 me-2"></i>Ir para o Dashboard
                </a>
                <a href="{{ route('subscription.index') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-receipt me-2"></i>Minha assinatura
                </a>
            </div>
        </div>

        @if(! $invoice->isPaid())
        <div id="pay-box">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(14,165,233,.12);display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-qr-code" style="font-size:1.25rem;color:#38BDF8;"></i>
                </div>
                <div>
                    <h4 class="mb-0 fw-bold" style="color:#f1f5f9;">Pagamento da assinatura</h4>
                    <small style="color:rgba(148,163,184,.6);">
                        {{ $invoice->planLabel() }} · {{ $invoice->periodLabel() }} — <strong style="color:#e2e8f0;">{{ $invoice->amountFormatted() }}</strong>
                        · vence em {{ $invoice->due_date->format('d/m/Y') }}
                    </small>
                </div>
            </div>

            @if($invoice->status === 'cancelled')
                <div class="alert alert-secondary">Esta cobrança foi cancelada. <a href="{{ route('upgrade') }}">Escolha um plano</a> para gerar uma nova.</div>
            @else
            <div class="card card-dark-bg mb-3">
                <div class="card-body p-4 text-center">
                    @if($invoice->pix_emv)
                        <h6 class="fw-semibold mb-3" style="color:#e2e8f0;"><i class="bi bi-lightning-charge me-1" style="color:#4ade80;"></i>Pague com Pix — liberação imediata</h6>
                        <div class="d-inline-block p-3 bg-white rounded-3 mb-3">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(220)->margin(0)->generate($invoice->pix_emv) !!}
                        </div>
                        <div class="input-group mb-2">
                            <input type="text" id="pix-code" class="form-control form-control-sm" value="{{ $invoice->pix_emv }}" readonly>
                            <button class="btn btn-sm btn-primary" type="button" onclick="copyText('pix-code', this)" style="background:var(--brand-sky);border:none;">
                                <i class="bi bi-clipboard me-1"></i>Copiar
                            </button>
                        </div>
                        <small class="text-soft">Abra o app do seu banco, escolha <strong>Pix Copia e Cola</strong> ou leia o QR Code.</small>
                    @else
                        <p class="text-soft mb-0">QR Code Pix indisponível para esta cobrança — use o boleto abaixo.</p>
                    @endif

                    <div id="waiting" class="mt-3 small" style="color:#38BDF8;">
                        <span class="spinner-border spinner-border-sm me-1"></span>Aguardando pagamento... esta página atualiza sozinha.
                    </div>
                </div>
            </div>

            @if($invoice->digitable_line || $invoice->boleto_url)
            <div class="card card-dark-bg mb-3">
                <div class="card-body p-4">
                    <h6 class="fw-semibold mb-3" style="color:#e2e8f0;"><i class="bi bi-upc me-1"></i>Ou pague com boleto</h6>
                    @if($invoice->digitable_line)
                    <div class="input-group mb-2">
                        <input type="text" id="boleto-code" class="form-control form-control-sm" value="{{ $invoice->digitable_line }}" readonly>
                        <button class="btn btn-sm btn-outline-secondary" type="button" onclick="copyText('boleto-code', this)">
                            <i class="bi bi-clipboard me-1"></i>Copiar
                        </button>
                    </div>
                    @endif
                    @if($invoice->boleto_url)
                    <a href="{{ $invoice->boleto_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Abrir boleto (PDF)
                    </a>
                    @endif
                    <small class="text-soft d-block mt-2">O boleto é compensado em até 2 dias úteis; o plano é liberado automaticamente.</small>
                </div>
            </div>
            @endif
            @endif

            <a href="{{ route('upgrade') }}" class="text-soft small"><i class="bi bi-arrow-left me-1"></i>Voltar aos planos</a>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function copyText(id, btn) {
    const el = document.getElementById(id);
    navigator.clipboard.writeText(el.value).then(() => {
        const old = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copiado';
        setTimeout(() => btn.innerHTML = old, 2000);
    });
}
@if($invoice->isOpen())
(function poll() {
    let tries = 0;
    const timer = setInterval(async () => {
        if (++tries > 360) { clearInterval(timer); return; } // ~30 min
        try {
            const r = await fetch(@json(route('subscription.invoice.status', $invoice)), { headers: { 'Accept': 'application/json' } });
            const data = await r.json();
            if (data.paid) {
                clearInterval(timer);
                document.getElementById('pay-box')?.remove();
                document.getElementById('paid-box').classList.remove('d-none');
            } else if (data.status === 'cancelled') {
                clearInterval(timer);
                location.reload();
            }
        } catch (e) {}
    }, 5000);
})();
@endif
</script>
@endpush
@endsection
