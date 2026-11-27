<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Receta — {{ $record->pet->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 8px; margin-bottom: 16px; }
        .clinic { font-size: 18px; font-weight: bold; color: #4f46e5; }
        .muted { color: #6b7280; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 3px 0; vertical-align: top; }
        .items th { background: #eef2ff; text-align: left; padding: 6px; font-size: 11px; }
        .items td { border-bottom: 1px solid #e5e7eb; padding: 6px; }
        h2 { font-size: 14px; margin: 18px 0 6px; }
        .signature { margin-top: 70px; width: 45%; margin-left: auto; text-align: center; border-top: 1px solid #1f2937; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="clinic">{{ $clinic['name'] }}</div>
        <div class="muted">
            {{ $clinic['address'] }} · Tel. {{ $clinic['phone'] }}
            @if ($clinic['tax_id']) · RUC {{ $clinic['tax_id'] }} @endif
        </div>
    </div>

    <table class="info">
        <tr>
            <td><strong>Paciente:</strong> {{ $record->pet->name }} ({{ $record->pet->species->label() }}{{ $record->pet->breed ? ', '.$record->pet->breed : '' }})</td>
            <td style="text-align: right"><strong>Fecha:</strong> {{ $record->visit_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>Propietario:</strong> {{ $record->pet->client->full_name }}</td>
            <td style="text-align: right">{{ $record->weight ? 'Peso: '.$record->weight.' kg' : '' }}</td>
        </tr>
        @if ($record->diagnosis)
            <tr><td colspan="2"><strong>Diagnóstico:</strong> {{ $record->diagnosis }}</td></tr>
        @endif
    </table>

    @if ($prescription->items->isNotEmpty())
        <h2>Rp.</h2>
        <table class="items">
            <thead>
                <tr><th>Medicamento</th><th>Dosis</th><th>Frecuencia</th><th>Duración</th><th>Notas</th></tr>
            </thead>
            <tbody>
                @foreach ($prescription->items as $item)
                    <tr>
                        <td><strong>{{ $item->medication }}</strong></td>
                        <td>{{ $item->dose }}</td>
                        <td>{{ $item->frequency }}</td>
                        <td>{{ $item->duration }}</td>
                        <td>{{ $item->notes }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($prescription->instructions)
        <h2>Indicaciones</h2>
        <p style="white-space: pre-line">{{ $prescription->instructions }}</p>
    @endif

    <div class="signature">
        {{ $record->veterinarian->name }}<br>
        <span class="muted">Médico veterinario{{ $record->veterinarian->license_number ? ' · C.M.V.P. '.$record->veterinarian->license_number : '' }}</span>
    </div>
</body>
</html>
