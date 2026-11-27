<x-app-layout>
    <x-slot name="title">Consulta de {{ $record->pet->name }}</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Consulta: {{ $record->reason }}</h2>
            <p class="text-sm text-gray-500">
                {{ $record->pet->name }} · {{ $record->visit_date->format('d/m/Y H:i') }} · {{ $record->veterinarian->name }}
            </p>
        </div>
        <div class="flex gap-2">
            <x-link-button variant="secondary" :href="route('pets.show', $record->pet)">Ver mascota</x-link-button>
            @can('update', $record)
                <x-link-button :href="route('medical-records.edit', $record)">Editar</x-link-button>
            @endcan
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card title="Detalle de la consulta" class="lg:col-span-2">
            <dl class="space-y-4 text-sm">
                @foreach (['symptoms' => 'Síntomas', 'diagnosis' => 'Diagnóstico', 'treatment' => 'Tratamiento', 'observations' => 'Observaciones'] as $field => $label)
                    <div>
                        <dt class="text-gray-500">{{ $label }}</dt>
                        <dd class="whitespace-pre-line">{{ $record->{$field} ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-card>

        <x-card title="Signos vitales">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                <div><dt class="text-gray-500">Peso</dt><dd class="font-medium">{{ $record->weight ? $record->weight.' kg' : '—' }}</dd></div>
                <div><dt class="text-gray-500">Temperatura</dt><dd class="font-medium">{{ $record->temperature ? $record->temperature.' °C' : '—' }}</dd></div>
                <div><dt class="text-gray-500">Frec. cardiaca</dt><dd class="font-medium">{{ $record->heart_rate ? $record->heart_rate.' lpm' : '—' }}</dd></div>
                <div><dt class="text-gray-500">Próxima visita</dt><dd class="font-medium">{{ $record->next_visit_date?->format('d/m/Y') ?? '—' }}</dd></div>
                @if ($record->appointment)
                    <div class="col-span-2">
                        <dt class="text-gray-500">Cita</dt>
                        <dd><a href="{{ route('appointments.show', $record->appointment) }}" class="text-indigo-600 hover:underline">#{{ $record->appointment->id }} · {{ $record->appointment->service->name }}</a></dd>
                    </div>
                @endif
            </dl>
        </x-card>
    </div>
</x-app-layout>
