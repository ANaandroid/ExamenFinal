@use('App\Enums\SoapSection')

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
            @can('delete', $record)
                <form method="POST" action="{{ route('medical-records.destroy', $record) }}" onsubmit="return confirm('¿Eliminar esta consulta y sus archivos?')">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Eliminar</x-danger-button>
                </form>
            @endcan
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card title="Consulta (SOAP)" class="lg:col-span-2">
            <div class="space-y-5 text-sm">
                @foreach (SoapSection::cases() as $section)
                    <section>
                        <h4 class="font-semibold text-brand-700">{{ $section->value }} · {{ $section->label() }}</h4>
                        <dl class="mt-2 space-y-2 border-s-2 border-brand-100 ps-3">
                            @if ($section === SoapSection::Subjective)
                                <div><dt class="text-gray-500">Motivo</dt><dd>{{ $record->reason }}</dd></div>
                            @endif
                            @if ($section === SoapSection::Objective)
                                <div class="flex flex-wrap gap-x-6">
                                    <span><span class="text-gray-500">Peso:</span> {{ $record->weight ? $record->weight.' kg' : '—' }}</span>
                                    <span><span class="text-gray-500">Temperatura:</span> {{ $record->temperature ? $record->temperature.' °C' : '—' }}</span>
                                    <span><span class="text-gray-500">Frec. cardiaca:</span> {{ $record->heart_rate ? $record->heart_rate.' lpm' : '—' }}</span>
                                </div>
                            @endif
                            @foreach ($section->textFields() as $field => $label)
                                <div>
                                    <dt class="text-gray-500">{{ $label }}</dt>
                                    <dd class="whitespace-pre-line">{{ $record->{$field} ?: '—' }}</dd>
                                </div>
                            @endforeach
                            @if ($section === SoapSection::Plan)
                                <div><dt class="text-gray-500">Próxima visita</dt><dd>{{ $record->next_visit_date?->format('d/m/Y') ?? '—' }}</dd></div>
                            @endif
                        </dl>
                    </section>
                @endforeach
            </div>
        </x-card>

        @if ($record->prescription)
            <x-card title="Receta" class="lg:col-span-2 lg:order-last" :padding="false">
                <x-slot name="actions">
                    <div class="flex items-center gap-2">
                        <x-whatsapp-button :url="$prescriptionWhatsappUrl" label="Enviar" />
                        @can('view', $record->prescription)
                            <x-link-button variant="secondary" :href="route('prescriptions.pdf', $record->prescription)">Descargar PDF</x-link-button>
                        @endcan
                    </div>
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

        <x-card title="Adjuntos" class="lg:col-span-2 lg:order-last" :padding="false">
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($record->attachments as $attachment)
                    <li class="flex items-center justify-between gap-3 px-6 py-3">
                        <a href="{{ route('attachments.show', $attachment) }}" target="_blank" rel="noopener" class="truncate text-brand-600 hover:underline">
                            {{ $attachment->isImage() ? '🖼' : '📄' }} {{ $attachment->original_name }}
                        </a>
                        <span class="flex shrink-0 items-center gap-3 text-xs text-gray-500">
                            {{ $attachment->humanSize() }}
                            @can('delete', $attachment)
                                <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" onsubmit="return confirm('¿Eliminar este archivo?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:underline">Eliminar</button>
                                </form>
                            @endcan
                        </span>
                    </li>
                @empty
                    <li class="px-6 py-4 text-gray-500">Sin archivos adjuntos.</li>
                @endforelse
            </ul>
            @can('update', $record)
                <form method="POST" action="{{ route('attachments.store', $record) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3 border-t border-gray-100 px-6 py-3">
                    @csrf
                    <input type="file" name="attachments[]" multiple required accept=".{{ implode(',.', config('vetcare.attachments.mimes')) }}" class="text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    <x-secondary-button type="submit">Adjuntar</x-secondary-button>
                    <x-input-error :messages="array_merge($errors->get('attachments'), ...array_values($errors->get('attachments.*')))" class="w-full" />
                </form>
            @endcan
        </x-card>

        <x-card title="Datos de la visita">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                <div><dt class="text-gray-500">Fecha</dt><dd class="font-medium">{{ $record->visit_date->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-gray-500">Veterinario</dt><dd class="font-medium">{{ $record->veterinarian->name }}</dd></div>
                @if ($record->appointment)
                    <div class="col-span-2">
                        <dt class="text-gray-500">Cita</dt>
                        <dd><a href="{{ route('appointments.show', $record->appointment) }}" class="text-brand-600 hover:underline">#{{ $record->appointment->id }} · {{ $record->appointment->service->name }}</a></dd>
                    </div>
                @endif
            </dl>
        </x-card>
    </div>
</x-app-layout>
