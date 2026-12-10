@php
    $brl = fn (?int $cents) => $cents ? 'R$ ' . number_format($cents / 100, 2, ',', '.') : null;
    $pro      = $plans['pro_launch'];
    $proFull  = $plans['pro'];
    $business = $plans['business'];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif;}
  .wrapper{max-width:580px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);}
  .header{background:linear-gradient(135deg,#0c4a6e 0%,#0284c7 100%);padding:36px 40px;text-align:center;}
  .header h1{color:#fff;font-size:22px;margin:14px 0 4px;}
  .header p{color:rgba(255,255,255,.8);font-size:14px;margin:0;}
  .body{padding:36px 40px;}
  .body h2{color:#1e293b;font-size:18px;margin:0 0 12px;}
  .body p{color:#475569;font-size:15px;line-height:1.65;margin:0 0 16px;}
  .info-box{background:#F0F9FF;border:1px solid #BAE6FD;border-radius:8px;padding:16px 20px;color:#075985;font-size:14px;margin-bottom:24px;line-height:1.6;}
  .plan-card{border:1px solid #e2e8f0;border-radius:10px;padding:18px 20px;margin-bottom:14px;}
  .plan-card.featured{border:2px solid #0EA5E9;}
  .plan-card h3{color:#1e293b;font-size:16px;margin:0 0 6px;}
  .plan-card ul{color:#64748b;font-size:13px;margin:8px 0 0;padding-left:18px;line-height:1.6;}
  .price{color:#0EA5E9;font-size:20px;font-weight:700;}
  .price small{font-size:13px;color:#64748b;font-weight:400;}
  .old{color:#94a3b8;font-size:13px;text-decoration:line-through;margin-left:6px;}
  .annual{color:#16a34a;font-size:13px;margin-top:2px;}
  .tag{display:inline-block;background:#E0F2FE;color:#0369A1;font-size:11px;font-weight:700;padding:2px 8px;border-radius:20px;margin-left:6px;vertical-align:middle;}
  .btn{display:inline-block;background:linear-gradient(135deg,#0284c7,#0EA5E9);color:#fff!important;text-decoration:none;padding:14px 34px;border-radius:8px;font-weight:700;font-size:15px;margin:8px 0 8px;}
  .pay{color:#64748b;font-size:13px;text-align:center;margin:0 0 8px;}
  .footer{background:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 40px;text-align:center;}
  .footer p{color:#94a3b8;font-size:12px;margin:0;}
  .footer a{color:#0EA5E9;text-decoration:none;}
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <svg width="48" height="48" viewBox="0 0 32 32" fill="none"><rect width="32" height="32" rx="7" fill="rgba(255,255,255,.1)"/><path d="M7 10h5.5L16 16l3.5-6H25L18 22h-4L7 10Z" fill="#fff"/><circle cx="24" cy="10" r="2.2" fill="rgba(255,255,255,.6)"/></svg>
    @if($winback)
      <h1>Sentimos sua falta!</h1>
      <p>Seus dados continuam guardados no Invexa</p>
    @else
      <h1>Seu teste grátis terminou</h1>
      <p>Continue de onde parou escolhendo um plano</p>
    @endif
  </div>
  <div class="body">
    <h2>Olá, {{ $user->name }}!</h2>

    @if($winback)
      <p>Há um tempo você testou o Invexa
        @if($user->company) com a <strong>{{ $user->company->name }}</strong>@endif.
        Queremos te convidar a voltar: agora a assinatura pode ser paga por <strong>Pix ou boleto</strong>,
        e o plano Pro está com <strong>preço de lançamento</strong>.</p>
    @else
      <p>Os {{ \App\Models\Company::TRIAL_DAYS }} dias de teste grátis do Invexa
        @if($user->company) da <strong>{{ $user->company->name }}</strong> @endif
        chegaram ao fim. Obrigado por experimentar!</p>
    @endif

    <div class="info-box">
      🔒 <strong>Seus dados estão guardados com segurança</strong> — produtos, clientes, vendas e estoque continuam lá.
      O acesso fica pausado até você escolher um plano, e é liberado na hora após a confirmação do pagamento.
    </div>

    <div class="plan-card featured">
      <h3>Plano {{ $pro['label'] }} <span class="tag">OFERTA DE LANÇAMENTO</span></h3>
      <div class="price">{{ $brl($pro['monthly']) }} <small>/mês</small>
        @if($proFull['monthly'] > $pro['monthly'])<span class="old">{{ $brl($proFull['monthly']) }}</span>@endif
      </div>
      @if($pro['annual'])
        <div class="annual">ou {{ $brl($pro['annual']) }} no plano anual</div>
      @endif
      <ul>
        <li>Até 500 produtos, 1.000 clientes e 10 usuários</li>
        <li>PDV completo e contas a pagar/receber</li>
        <li>Todos os relatórios + PDF/CSV</li>
      </ul>
    </div>

    <div class="plan-card">
      <h3>Plano {{ $business['label'] }}</h3>
      <div class="price">{{ $brl($business['monthly']) }} <small>/mês</small></div>
      @if($business['annual'])
        <div class="annual">ou {{ $brl($business['annual']) }} no plano anual</div>
      @endif
      <ul>
        <li>Produtos, clientes e usuários ilimitados</li>
        <li>Todos os recursos do Pro + API REST</li>
        <li>Suporte prioritário e onboarding assistido</li>
      </ul>
    </div>

    <div style="text-align:center;margin-top:24px;">
      <a href="{{ $upgradeUrl }}" class="btn">Escolher meu plano →</a>
    </div>
    <p class="pay">Pagamento por <strong>Pix</strong> ou <strong>boleto</strong> · sem cartão de crédito</p>
  </div>
  <div class="footer">
    <p>Desenvolvido por <a href="https://castilhotech.dev.br/">Castilho Tech</a> &nbsp;·&nbsp; <a href="https://www.instagram.com/castilho_tech/">@castilho_tech</a> &nbsp;·&nbsp; {{ date('Y') }}</p>
  </div>
</div>
</body>
</html>
