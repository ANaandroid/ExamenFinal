<x-app-layout>
    <x-slot name="title">Registrar consulta</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Registrar consulta: {{ $appointment->pet->name }}</h2>
            <p class="text-sm text-gray-500">
                Cita #{{ $appointment->id }} · {{ $appointment->service->name }} · {{ $appointment->starts_at->format('d/m/Y H:i') }}
            </p>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @if ($appointment->pet->allergies)
            <div class="rounded-md bg-red-50 p-3 text-sm font-medium text-red-700">⚠ Alergias: {{ $appointment->pet->allergies }}</div>
        @endif
        <x-card>
            <p class="mb-4 text-sm text-gray-500">Al guardar, la cita quedará marcada como <strong>atendida</strong>.</p>
            <form method="POST" enctype="multipart/form-data" action="{{ route('medical-records.store', $appointment) }}">
                @include('medical-records._form', ['submitLabel' => 'Guardar consulta'])
            </form>
        </x-card>
    </div>
</x-app-layout>
