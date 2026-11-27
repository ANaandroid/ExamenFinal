<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->code() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 8px; margin-bottom: 14px; }
        .clinic { font-size: 18px; font-weight: bold; color: #4f46e5; }
        .muted { color: #6b7280; font-size: 11px; }
        .code { float: right; text-align: right; border: 1px solid #4f46e5; padding: 6px 10px; }
        table { width: 100%; border-collapse: collapse; }
        .items th { background: #eef2ff; text-align: left; padding: 6px; font-size: 11px; }
        .items td { border-bottom: 1px solid #e5e7eb; padding: 6px; }
        .right { text-align: right; }
        .voided { color: #b91c1c; font-size: 16px; font-weight: bold; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="header">
        <div class="code">
            <strong>COMPROBANTE INTERNO</strong><br>{{ $invoice->code() }}
        </div>
        <div class="clinic">{{ $clinic['name'] }}</div>
        <div class="muted">{{ $clinic['address'] }} · Tel. {{ $clinic['phone'] }}@if ($clinic['tax_id']) · RUC {{ $clinic['tax_id'] }}@endif</div>
    </div>

    @if ($invoice->isVoided())
        <p class="voided">ANULADO — {{ $invoice->void_reason }}</p>
    @endif

    <p><strong>Cliente:</strong> {{ $invoice->customer_name }}<br>
       <strong>Fecha:</strong> {{ $invoice->issued_at->format('d/m/Y H:i') }}</p>

    <table class="items">
        <thead><tr><th>Descripción</th><th class="right">Cant.</th><th class="right">P. unit.</th><th class="right">Importe</th></tr></thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ (float) $item->quantity }}</td>
                    <td class="right">{{ money($item->unit_price) }}</td>
                    <td class="right">{{ money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 10px; width: 45%; margin-left: auto;">
        <tr><td>Subtotal</td><td class="right">{{ money($invoice->subtotal) }}</td></tr>
        <tr><td>Descuento</td><td class="right">− {{ money($invoice->discount) }}</td></tr>
        <tr><td><strong>Total</strong></td><td class="right"><strong>{{ money($invoice->total) }}</strong></td></tr>
        <tr><td>Pagado</td><td class="right">{{ money(App\Support\Money::fromCents($invoice->paidCents())) }}</td></tr>
    </table>

    @php($wallet = config('vetcare.billing.wallet'))
    @if (filled($wallet['number']) && ! $invoice->isVoided())
        <p style="margin-top: 18px; padding: 8px; border: 1px solid #7c3aed; color: #5b21b6;">
            <strong>Pago con Yape / Plin:</strong> {{ $wallet['number'] }}@if (filled($wallet['holder'])) — {{ $wallet['holder'] }}@endif
        </p>
    @endif

    <p class="muted" style="margin-top: 30px;">Documento interno sin valor tributario. Atendido por {{ $invoice->issuer->name }}.</p>
</body>
</html>
