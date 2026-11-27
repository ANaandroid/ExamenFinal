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

        @if ($record->prescription)
            <x-card title="Receta" class="lg:col-span-2 lg:order-last" :padding="false">
                <x-slot name="actions">
                    @can('view', $record->prescription)
                        <x-link-button variant="secondary" :href="route('prescriptions.pdf', $record->prescription)">Descargar PDF</x-link-button>
                    @endcan
                </x-slot>
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($record->prescription->items as $item)
                        <li class="px-6 py-3">
                            <span class="font-medium">{{ $item->medication }}</span> — {{ $item->dose }}, {{ $item->frequency }}, {{ $item->duration }}
                            @if ($item->notes) <span class="text-gray-500">({{ $item->notes }})</span> @endif
                        </li>
                    @endforeach
                </ul>
                @if ($record->prescription->instructions)
                    <p class="whitespace-pre-line border-t border-gray-100 px-6 py-3 text-sm text-gray-600">{{ $record->prescription->instructions }}</p>
                @endif
            </x-card>
        @endif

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
