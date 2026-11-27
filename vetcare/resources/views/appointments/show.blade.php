@use('App\Enums\AppointmentStatus')

<x-app-layout>
    <x-slot name="title">Cita #{{ $appointment->id }}</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Cita #{{ $appointment->id }} <x-status-badge :appointment="$appointment" class="ms-2 align-middle" />
            </h2>
            <p class="text-sm text-gray-500">
                {{ ucfirst($appointment->starts_at->translatedFormat('l d \d\e F \d\e Y')) }},
                {{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }}
            </p>
        </div>
        <div class="flex gap-2">
            <x-whatsapp-button :url="$whatsappUrl" label="Recordar por WhatsApp" class="self-center" />
            <x-link-button variant="secondary" :href="route('appointments.index')">Volver</x-link-button>
            @can('update', $appointment)
                <x-link-button :href="route('appointments.edit', $appointment)">Reprogramar</x-link-button>
            @endcan
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card title="Detalle" class="lg:col-span-2">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                <div>
                    <dt class="text-gray-500">Mascota</dt>
                    <dd class="font-medium">
                        <a href="{{ route('pets.show', $appointment->pet) }}" class="text-indigo-600 hover:underline">{{ $appointment->pet->name }}</a>
                        <span class="text-gray-500">({{ $appointment->pet->species->label() }}{{ $appointment->pet->breed ? ', '.$appointment->pet->breed : '' }})</span>
                    </dd>
                    @if ($appointment->pet->allergies)
                        <dd class="mt-1 text-xs font-medium text-red-600">⚠ Alergias: {{ $appointment->pet->allergies }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-gray-500">Dueño</dt>
                    <dd class="font-medium">{{ $appointment->pet->client->full_name }}</dd>
                    <dd class="text-gray-500">{{ $appointment->pet->client->phone }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Servicio</dt>
                    <dd class="font-medium">{{ $appointment->service->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Precio</dt>
                    <dd class="font-medium">{{ money($appointment->price) }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Veterinario</dt>
                    <dd class="font-medium">{{ $appointment->veterinarian->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Registrada por</dt>
                    <dd class="font-medium">{{ $appointment->creator?->name ?? '—' }} <span class="text-gray-500">el {{ $appointment->created_at->format('d/m/Y H:i') }}</span></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-500">Motivo</dt>
                    <dd class="font-medium">{{ $appointment->reason ?: '—' }}</dd>
                </div>
                @if ($appointment->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Notas</dt>
                        <dd>{{ $appointment->notes }}</dd>
                    </div>
                @endif
                @if ($appointment->cancellation_reason)
                    <div class="sm:col-span-2 rounded-md bg-red-50 p-3">
                        <dt class="text-red-700">Motivo de cancelación</dt>
                        <dd class="text-red-800">{{ $appointment->cancellation_reason }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <div class="space-y-6">
            @php($canCancel = $transitions->contains(AppointmentStatus::Cancelled))

            @if ($canRecordConsultation || $appointment->medicalRecord)
                <x-card title="Consulta">
                    @if ($appointment->medicalRecord)
                        <p class="text-sm text-gray-600">Diagnóstico: {{ $appointment->medicalRecord->diagnosis ?: '—' }}</p>
                        <a href="{{ route('medical-records.show', $appointment->medicalRecord) }}" class="mt-2 inline-block text-sm font-semibold text-indigo-600 hover:underline">Ver consulta</a>
                    @else
                        <x-link-button :href="route('medical-records.create', $appointment)" class="w-full justify-center">Registrar consulta</x-link-button>
                        <p class="mt-2 text-xs text-gray-500">Al guardarla, la cita quedará como atendida.</p>
                    @endif
                </x-card>
            @endif

            @if ($transitions->isNotEmpty())
                <x-card title="Acciones">
                    <div class="space-y-2" x-data="{ cancelling: false }">
                        @foreach ($transitions->reject(AppointmentStatus::Cancelled) as $status)
                            <form method="POST" action="{{ route('appointments.status', $appointment) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status->value }}">
                                <x-secondary-button type="submit" class="w-full justify-center">Marcar como {{ mb_strtolower($status->label()) }}</x-secondary-button>
                            </form>
                        @endforeach

                        @if ($canCancel)
                            <x-danger-button type="button" class="w-full justify-center" x-show="!cancelling" @click="cancelling = true">Cancelar cita</x-danger-button>
                            <form method="POST" action="{{ route('appointments.status', $appointment) }}" x-show="cancelling" x-cloak class="space-y-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ AppointmentStatus::Cancelled->value }}">
                                <x-input-label for="cancellation_reason" value="Motivo de la cancelación" />
                                <x-text-input id="cancellation_reason" name="cancellation_reason" class="block w-full" required />
                                <div class="flex gap-2">
                                    <x-secondary-button type="button" @click="cancelling = false">Volver</x-secondary-button>
                                    <x-danger-button>Confirmar</x-danger-button>
                                </div>
                            </form>
                        @endif
                        <x-input-error :messages="$errors->get('cancellation_reason')" class="mt-2" />
                    </div>
                </x-card>
            @endif

            @can('delete', $appointment)
                <form method="POST" action="{{ route('appointments.destroy', $appointment) }}" onsubmit="return confirm('¿Eliminar definitivamente esta cita?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm text-red-600 hover:underline">Eliminar cita del sistema</button>
                </form>
            @endcan
        </div>
    </div>
</x-app-layout>
