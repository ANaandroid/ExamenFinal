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
        .soap { margin-top: 12px; border: 1px solid #e5e7eb; }
        .soap td { padding: 5px 6px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .soap .letter { width: 18px; font-weight: bold; color: #4f46e5; text-align: center; background: #eef2ff; }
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
            <td></td>
        </tr>
    </table>

    <table class="soap">
        <tr><td class="letter">S</td><td><strong>Motivo:</strong> {{ $record->reason }}{{ $record->symptoms ? ' · '.$record->symptoms : '' }}</td></tr>
        <tr><td class="letter">O</td><td>
            Peso: {{ $record->weight ? $record->weight.' kg' : '—' }} · T°: {{ $record->temperature ? $record->temperature.' °C' : '—' }} · FC: {{ $record->heart_rate ? $record->heart_rate.' lpm' : '—' }}
            @if ($record->physical_exam)<br>{{ $record->physical_exam }}@endif
        </td></tr>
        <tr><td class="letter">A</td><td><strong>Diagnóstico:</strong> {{ $record->diagnosis ?: '—' }}</td></tr>
        <tr><td class="letter">P</td><td>
            {{ $record->treatment ?: 'Ver receta.' }}
            @if ($record->next_visit_date)<br><strong>Próxima visita:</strong> {{ $record->next_visit_date->format('d/m/Y') }}@endif
        </td></tr>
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
