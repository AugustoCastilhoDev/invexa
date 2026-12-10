@extends('layouts.app')

@section('title', 'Confirmar assinatura')

@section('content')
@php
    $planLabel   = config("plans.$plan.label", ucfirst($plan));
    $periodLabel = $billing === 'annual' ? 'Anual' : 'Mensal';
    $amountLabel = 'R$ ' . number_format($amount / 100, 2, ',', '.');
    $docValue    = old('document', $company->cnpj);
@endphp
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">

        <div class="d-flex align-items-center gap-3 mb-4">
            <div style="width:42px;height:42px;border-radius:10px;background:rgba(14,165,233,.12);display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-bag-check" style="font-size:1.25rem;color:#38BDF8;"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-bold" style="color:#f1f5f9;">Confirmar assinatura</h4>
                <small style="color:rgba(148,163,184,.6);">Pagamento por Pix ou boleto</small>
            </div>
        </div>

        <div class="card card-dark-bg mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <div class="text-soft" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.08em;">Plano</div>
                        <h3 class="fw-bold mb-0" style="color:#38BDF8;">{{ $planLabel }} <small class="text-soft fs-6 fw-normal">· {{ $periodLabel }}</small></h3>
                    </div>
                    <div class="text-end">
                        <div class="text-soft" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.08em;">Total</div>
                        <div class="fs-3 fw-bold" style="color:#f1f5f9;">{{ $amountLabel }}</div>
                        <small class="text-soft">{{ $billing === 'annual' ? 'cobrança única por 12 meses' : 'por mês' }}</small>
                    </div>
                </div>

                <hr style="border-color:rgba(14,165,233,.1);">

                <form method="POST" action="{{ route('subscription.checkout') }}" id="confirm-form">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $plan }}">
                    <input type="hidden" name="billing" value="{{ $billing }}">

                    <label for="document" class="form-label fw-semibold" style="color:#e2e8f0;">CNPJ ou CPF do pagador</label>
                    <input type="text" name="document" id="document" inputmode="numeric" maxlength="18"
                           class="form-control @error('document') is-invalid @enderror"
                           value="{{ $docValue }}" placeholder="00.000.000/0000-00" required>
                    @error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @error('plan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <small class="text-soft d-block mt-1">Necessário para registrar o boleto. Usaremos o mesmo nas renovações.</small>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold mt-4" style="background:var(--brand-sky);border:none;">
                        <i class="bi bi-qr-code me-2"></i>Gerar Pix / boleto
                    </button>
                </form>

                <ul class="list-unstyled text-soft small mt-4 mb-0" style="line-height:1.8;">
                    <li><i class="bi bi-lightning-charge me-1" style="color:#4ade80;"></i>Pagando por Pix, o plano é liberado em poucos segundos.</li>
                    <li><i class="bi bi-upc me-1"></i>Pelo boleto, a liberação ocorre após a compensação (até 2 dias úteis).</li>
                    <li><i class="bi bi-arrow-repeat me-1"></i>Antes de cada vencimento enviamos a nova cobrança por e-mail. Sem fidelidade.</li>
                </ul>
            </div>
        </div>

        <a href="{{ route('upgrade') }}" class="text-soft small"><i class="bi bi-arrow-left me-1"></i>Voltar aos planos</a>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const input = document.getElementById('document');
    const mask = v => {
        v = v.replace(/\D/g, '').slice(0, 14);
        if (v.length <= 11) {
            return v.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        }
        return v.replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                .replace(/\.(\d{3})(\d)/, '.$1/$2').replace(/(\d{4})(\d)/, '$1-$2');
    };
    input.value = mask(input.value);
    input.addEventListener('input', () => input.value = mask(input.value));
    document.getElementById('confirm-form').addEventListener('submit', e => {
        const btn = e.target.querySelector('button[type=submit]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Gerando cobrança...';
    });
})();
</script>
@endpush
@endsection
