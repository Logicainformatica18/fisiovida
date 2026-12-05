<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Comprobante {{ $payment->receiptNumber() }}</title>
<style>
    @page { margin: 28px 32px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1f2937; }
    h1 { font-size: 15px; margin: 0; }
    .muted { color: #6b7280; }
    .head { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 8px; margin-bottom: 10px; }
    .head td { vertical-align: top; }
    .number { text-align: right; font-size: 13px; font-weight: bold; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.items th { text-align: left; border-bottom: 1px solid #9ca3af; padding: 4px 0; font-size: 9.5px; text-transform: uppercase; color: #4b5563; }
    table.items td { padding: 5px 0; border-bottom: 1px solid #e5e7eb; }
    .right { text-align: right; }
    .total td { font-weight: bold; font-size: 12px; border-bottom: none; padding-top: 8px; }
    .void { margin: 10px 0; padding: 8px; border: 2px solid #b91c1c; color: #b91c1c; font-weight: bold; text-align: center; font-size: 13px; }
    .footer { margin-top: 18px; font-size: 9px; color: #6b7280; }
    dl { margin: 0; }
    .meta td { padding: 1px 12px 1px 0; }
</style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>{{ $clinic['clinic_name'] }}</h1>
                @if ($clinic['ruc'])<div class="muted">RUC {{ $clinic['ruc'] }}</div>@endif
                @if ($clinic['address'])<div class="muted">{{ $clinic['address'] }}</div>@endif
                @if ($clinic['phone'])<div class="muted">Tel. {{ $clinic['phone'] }}</div>@endif
            </td>
            <td class="number">
                COMPROBANTE INTERNO<br>{{ $payment->receiptNumber() }}
            </td>
        </tr>
    </table>

    @if ($payment->isVoided())
        <div class="void">ANULADO el {{ $payment->voided_at->timezone(config('app.timezone'))->format('d/m/Y') }}</div>
    @endif

    <table class="meta">
        <tr><td class="muted">Paciente</td><td>{{ $patient->full_name }}</td></tr>
        <tr><td class="muted">Documento</td><td>{{ $patient->document_type->shortLabel() }} {{ $patient->document_number }}</td></tr>
        <tr><td class="muted">Fecha de pago</td><td>{{ $payment->paid_on->format('d/m/Y') }}</td></tr>
        <tr><td class="muted">Método</td><td>{{ $payment->method->label() }}@if ($payment->reference) · Op. {{ $payment->reference }}@endif</td></tr>
    </table>

    <table class="items">
        <thead><tr><th>Concepto</th><th class="right">Importe</th></tr></thead>
        <tbody>
            @foreach ($lines as $line)
                <tr><td>{{ $line['description'] }}</td><td class="right">{{ $line['amount'] }}</td></tr>
            @endforeach
            <tr class="total"><td>Total pagado</td><td class="right">{{ \App\Support\Money::format($payment->amount_cents) }}</td></tr>
        </tbody>
    </table>

    <div class="footer">
        Registrado por {{ $payment->creator?->name ?? '—' }} el {{ $payment->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}.<br>
        Documento interno de control. No válido como comprobante de pago SUNAT.
        @if ($clinic['receipt_footer'])<br>{{ $clinic['receipt_footer'] }}@endif
    </div>
</body>
</html>
