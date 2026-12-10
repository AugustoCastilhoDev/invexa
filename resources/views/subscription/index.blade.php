@extends('layouts.app')

@section('title', 'Minha Assinatura')

@section('content')
@php
    $planLabels = [
        'free'     => ['label' => 'Free',     'color' => '#94a3b8'],
        'pro'      => ['label' => 'Pro',      'color' => '#38BDF8'],
        'business' => ['label' => 'Business', 'color' => '#c084fc'],
    ];
    $planInfo  = $planLabels[$company->plan] ?? ['label' => ucfirst($company->plan), 'color' => '#94a3b8'];
    $planColor = $planInfo['color'];
    $isPaid    = $company->hasActiveSubscription();
    $overdue   = $company->isPaymentOverdue();
    $openInvoice = $invoices->first(fn ($i) => $i->isOpen());
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="d-flex align-items-center gap-3 mb-4">
            <div style="width:42px;height:42px;border-radius:10px;background:rgba(14,165,233,.12);display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-receipt" style="font-size:1.25rem;color:#38BDF8;"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-bold" style="color:#f1f5f9;">Minha Assinatura</h4>
                <small style="color:rgba(148,163,184,.6);">Plano, validade e faturas</small>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($openInvoice)
            <div class="alert d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:rgba(234,179,8,.1);border:1px solid rgba(234,179,8,.3);color:#fde047;">
                <span><i class="bi bi-exclamation-circle me-1"></i>Fatura de {{ $openInvoice->amountFormatted() }} aguardando pagamento (vence {{ $openInvoice->due_date->format('d/m/Y') }}).</span>
                <a href="{{ route('subscription.invoice', $openInvoice) }}" class="btn btn-sm btn-warning fw-semibold">Pagar agora</a>
            </div>
        @endif

        <div class="card card-dark-bg mb-4" style="border-color:{{ $planColor }}33;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <div class="text-soft mb-1" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.08em;">Plano atual</div>
                        <h3 class="fw-bold mb-0" style="color:{{ $planColor }};">{{ $planInfo['label'] }}
                            @if($company->billing_period)<small class="text-soft fs-6 fw-normal">· {{ $company->billing_period === 'annual' ? 'Anual' : 'Mensal' }}</small>@endif
                        </h3>
                    </div>
                    <span class="badge px-3 py-2" style="background:{{ $planColor }}18;color:{{ $planColor }};border:1px solid {{ $planColor }}33;font-size:.8rem;">
                        @if($company->plan_manual)
                            <i class="bi bi-star me-1"></i>Cortesia
                        @elseif($overdue)
                            <i class="bi bi-exclamation-triangle me-1"></i>Pagamento pendente
                        @elseif($isPaid && ! $company->auto_renew)
                            <i class="bi bi-clock me-1"></i>Renovação cancelada
                        @elseif($isPaid)
                            <i class="bi bi-check-circle me-1"></i>Ativo
                        @elseif($company->isOnTrial())
                            <i class="bi bi-hourglass-split me-1"></i>Trial — {{ $company->trialDaysLeft() }} dias
                        @else
                            <i class="bi bi-gift me-1"></i>Gratuito
                        @endif
                    </span>
                </div>

                @if($isPaid)
                <hr style="border-color:rgba(14,165,233,.1);margin:1.25rem 0;">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="text-soft" style="font-size:.75rem;">{{ $company->auto_renew ? 'PRÓXIMO VENCIMENTO' : 'ACESSO ATÉ' }}</div>
                        <div class="fw-semibold" style="font-size:.95rem;color:#e2e8f0;">{{ $company->plan_expires_at->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-soft" style="font-size:.75rem;">FORMA DE PAGAMENTO</div>
                        <div class="fw-semibold" style="font-size:.95rem;color:#e2e8f0;">Pix ou boleto</div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <div class="card card-dark-bg mb-4">
            <div class="card-body p-4 d-flex flex-wrap gap-2">
                <a href="{{ route('upgrade') }}" class="btn btn-primary" style="background:var(--brand-sky);border:none;">
                    <i class="bi bi-rocket-takeoff me-1"></i>{{ $isPaid ? 'Mudar de plano' : 'Ver planos' }}
                </a>
                @if($isPaid && $company->auto_renew)
                    <form method="POST" action="{{ route('subscription.cancel') }}" onsubmit="return confirm('Cancelar a renovação? Você mantém o acesso até {{ $company->plan_expires_at->format('d/m/Y') }}.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancelar renovação</button>
                    </form>
                @elseif($isPaid)
                    <form method="POST" action="{{ route('subscription.reactivate') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-success"><i class="bi bi-arrow-repeat me-1"></i>Reativar renovação</button>
                    </form>
                @endif
            </div>
        </div>

        @if($invoices->count())
        <div class="card card-dark-bg">
            <div class="card-body p-4">
                <h6 class="fw-semibold mb-3" style="color:#e2e8f0;">Faturas</h6>
                <div class="table-responsive">
                <table class="table table-dark table-hover table-sm mb-0 align-middle">
                    <thead>
                        <tr class="text-soft"><th>Plano</th><th>Vencimento</th><th>Valor</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                        <tr>
                            <td>{{ $invoice->planLabel() }} · {{ $invoice->periodLabel() }}</td>
                            <td>{{ $invoice->due_date->format('d/m/Y') }}</td>
                            <td>{{ $invoice->amountFormatted() }}</td>
                            <td>
                                <span class="badge {{ match($invoice->status) { 'paid' => 'bg-success', 'late' => 'bg-danger', 'cancelled' => 'bg-secondary', default => 'bg-warning text-dark' } }}">
                                    {{ $invoice->statusLabel() }}
                                </span>
                                @if($invoice->paid_at)<small class="text-soft ms-1">{{ $invoice->paid_at->format('d/m/Y') }}</small>@endif
                            </td>
                            <td class="text-end">
                                @if($invoice->isOpen())
                                    <a href="{{ route('subscription.invoice', $invoice) }}" class="btn btn-sm btn-outline-primary py-0">Pagar</a>
                                @elseif($invoice->boleto_url && $invoice->isPaid())
                                    <a href="{{ $invoice->boleto_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary py-0">PDF</a>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection
