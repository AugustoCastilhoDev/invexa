<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fatura Invexa</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .header { background: #0EA5E9; padding: 32px; text-align: center; }
        .header h1 { color: #fff; margin: 0; font-size: 24px; }
        .header p { color: #e0f2fe; margin: 8px 0 0; font-size: 14px; }
        .body { padding: 32px; color: #374151; }
        .body h2 { color: #1f2937; margin-top: 0; }
        .box { background: #f0f9ff; border-left: 4px solid #0EA5E9; padding: 16px; border-radius: 4px; margin: 20px 0; font-size: 14px; line-height: 1.7; }
        .btn { display: inline-block; margin-top: 16px; padding: 12px 28px; background: #0EA5E9; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 15px; }
        .footer { background: #f9fafb; padding: 20px 32px; text-align: center; color: #9ca3af; font-size: 12px; border-top: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Invexa</h1>
            <p>Sistema de Gestão Empresarial</p>
        </div>
        <div class="body">
            <h2>Sua fatura está disponível</h2>
            <p>Olá, <strong>{{ $invoice->company->name }}</strong>!</p>
            <p>A renovação do seu plano está chegando. Para continuar sem interrupção, pague a fatura abaixo por Pix ou boleto.</p>
            <div class="box">
                <strong>Plano:</strong> {{ $invoice->planLabel() }} ({{ $invoice->periodLabel() }})<br>
                <strong>Valor:</strong> {{ $invoice->amountFormatted() }}<br>
                <strong>Vencimento:</strong> {{ $invoice->due_date->format('d/m/Y') }}
            </div>
            <a href="{{ route('subscription.invoice', $invoice) }}" class="btn">Pagar com Pix ou boleto →</a>
            @if($invoice->boleto_url)
            <p style="margin-top: 20px; font-size: 13px;">
                Prefere o PDF do boleto? <a href="{{ $invoice->boleto_url }}" style="color:#0EA5E9;">Baixar boleto</a>
            </p>
            @endif
            <p style="margin-top: 24px; font-size: 13px; color: #6b7280;">
                Se o pagamento não for identificado até {{ $invoice->due_date->copy()->addDays(\App\Services\Billing\BillingService::GRACE_DAYS)->format('d/m/Y') }},
                sua conta volta para o plano gratuito (seus dados continuam salvos).
            </p>
        </div>
        <div class="footer">
            © {{ date('Y') }} Invexa. Todos os direitos reservados.
        </div>
    </div>
</body>
</html>
