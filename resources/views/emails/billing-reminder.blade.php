@php
    $admin   = $company->users()->where('role', 'admin')->value('name');
    $hasPay  = $invoice && $invoice->isOpen();
    $expires = $expiresAt->format('d/m/Y');
    $suspend = $suspendDate->format('d/m/Y');
    $urgent  = in_array($stage, ['last_day', 'suspended']);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif;}
  .wrapper{max-width:580px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);}
  .header{padding:36px 40px;text-align:center;}
  .header.info{background:linear-gradient(135deg,#0c4a6e 0%,#0284c7 100%);}
  .header.urgent{background:linear-gradient(135deg,#7c2d12 0%,#c2410c 100%);}
  .header h1{color:#fff;font-size:22px;margin:14px 0 4px;}
  .header p{color:rgba(255,255,255,.8);font-size:14px;margin:0;}
  .body{padding:36px 40px;}
  .body h2{color:#1e293b;font-size:18px;margin:0 0 12px;}
  .body p{color:#475569;font-size:15px;line-height:1.65;margin:0 0 16px;}
  .box{background:#F0F9FF;border:1px solid #BAE6FD;border-radius:8px;padding:16px 20px;color:#075985;font-size:14px;margin-bottom:20px;line-height:1.7;}
  .box.urgent{background:#FEF2F2;border-color:#FECACA;color:#991b1b;}
  .btn{display:inline-block;color:#fff!important;text-decoration:none;padding:14px 34px;border-radius:8px;font-weight:700;font-size:15px;margin:8px 0 8px;}
  .btn.info{background:linear-gradient(135deg,#0284c7,#0EA5E9);}
  .btn.urgent{background:linear-gradient(135deg,#EA580C,#F97316);}
  .small{color:#64748b;font-size:13px;text-align:center;margin:0 0 8px;}
  .footer{background:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 40px;text-align:center;}
  .footer p{color:#94a3b8;font-size:12px;margin:0;}
  .footer a{color:#0EA5E9;text-decoration:none;}
</style>
</head>
<body>
<div class="wrapper">
  <div class="header {{ $urgent ? 'urgent' : 'info' }}">
    <svg width="48" height="48" viewBox="0 0 32 32" fill="none"><rect width="32" height="32" rx="7" fill="rgba(255,255,255,.1)"/><path d="M7 10h5.5L16 16l3.5-6H25L18 22h-4L7 10Z" fill="#fff"/><circle cx="24" cy="10" r="2.2" fill="rgba(255,255,255,.6)"/></svg>
    @switch($stage)
      @case('due_today')
        <h1>Sua fatura vence hoje</h1>
        <p>Pague por Pix e a renovação é confirmada na hora</p>
        @break
      @case('last_day')
        <h1>Último dia para pagar</h1>
        <p>Seu acesso será suspenso amanhã</p>
        @break
      @case('suspended')
        <h1>{{ $cancelled ? 'Seu plano terminou' : 'Acesso suspenso' }}</h1>
        <p>Seus dados continuam guardados no Invexa</p>
        @break
      @case('ending')
        <h1>Seu plano termina em {{ $expires }}</h1>
        <p>A renovação automática está desligada</p>
        @break
    @endswitch
  </div>
  <div class="body">
    <h2>Olá{{ $admin ? ', ' . $admin : '' }}!</h2>

    @switch($stage)
      @case('due_today')
        <p>A fatura de renovação do plano <strong>{{ $planLabel }}</strong> da <strong>{{ $company->name }}</strong> vence <strong>hoje ({{ $expires }})</strong> e ainda não identificamos o pagamento.</p>
        <p>Se você já pagou por boleto, pode desconsiderar: a compensação leva até 3 dias úteis.</p>
        @break
      @case('last_day')
        <p>O plano <strong>{{ $planLabel }}</strong> da <strong>{{ $company->name }}</strong> venceu em {{ $expires }} e o pagamento ainda não foi identificado.</p>
        <div class="box urgent">⚠️ <strong>Hoje é o último dia</strong> da tolerância. A partir de <strong>{{ $suspend }}</strong> o acesso ao sistema fica suspenso até o pagamento.</div>
        <p>Pague por <strong>Pix</strong> para liberar na hora.</p>
        @break
      @case('suspended')
        @if($cancelled)
          <p>O plano <strong>{{ $planLabel }}</strong> da <strong>{{ $company->name }}</strong> terminou em {{ $expires }}, como você solicitou ao cancelar a renovação.</p>
        @else
          <p>Não identificamos o pagamento da renovação do plano <strong>{{ $planLabel }}</strong> da <strong>{{ $company->name }}</strong>, que venceu em {{ $expires }}. Por isso, o acesso ao sistema foi suspenso.</p>
        @endif
        <div class="box">🔒 <strong>Nada foi apagado</strong> — produtos, clientes, vendas e estoque continuam guardados. Assim que o pagamento for confirmado, o acesso volta na hora.</div>
        @break
      @case('ending')
        <p>A renovação automática do plano <strong>{{ $planLabel }}</strong> da <strong>{{ $company->name }}</strong> foi cancelada. Seu acesso continua normal até <strong>{{ $expires }}</strong>.</p>
        <p>Depois dessa data, o acesso ao sistema fica suspenso (seus dados continuam guardados). Mudou de ideia? É só reativar a renovação — leva um clique.</p>
        @break
    @endswitch

    @if($hasPay && $stage !== 'ending')
      <div class="box">
        <strong>Plano:</strong> {{ $invoice->planLabel() }} ({{ $invoice->periodLabel() }})<br>
        <strong>Valor:</strong> {{ $invoice->amountFormatted() }}<br>
        <strong>Vencimento:</strong> {{ $invoice->due_date->format('d/m/Y') }}
      </div>
    @endif

    <div style="text-align:center;margin-top:24px;">
      <a href="{{ $actionUrl }}" class="btn {{ $urgent ? 'urgent' : 'info' }}">
        @if($stage === 'ending')
          Reativar renovação →
        @elseif($hasPay)
          Pagar com Pix ou boleto →
        @else
          Escolher um plano →
        @endif
      </a>
    </div>
    @if($hasPay && $invoice->boleto_url && $stage !== 'ending')
      <p class="small">Prefere o PDF do boleto? <a href="{{ $invoice->boleto_url }}" style="color:#0EA5E9;">Baixar boleto</a></p>
    @endif
  </div>
  <div class="footer">
    <p>Desenvolvido por <a href="https://castilhotech.dev.br/">Castilho Tech</a> &nbsp;·&nbsp; <a href="https://www.instagram.com/castilho_tech/">@castilho_tech</a> &nbsp;·&nbsp; {{ date('Y') }}</p>
  </div>
</div>
</body>
</html>
