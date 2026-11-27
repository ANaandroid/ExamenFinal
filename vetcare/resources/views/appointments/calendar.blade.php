<x-app-layout>
    <x-slot name="title">Agenda</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Agenda</h2>
        <div class="flex flex-wrap items-center gap-2">
            <x-select id="vet-filter" class="text-sm">
                <option value="">Todos los veterinarios</option>
                @foreach ($veterinarians as $vet)
                    <option value="{{ $vet->id }}" @selected(auth()->user()->veterinarian?->id === $vet->id)>{{ $vet->name }}</option>
                @endforeach
            </x-select>
            <x-link-button :href="route('appointments.create')">+ Nueva cita</x-link-button>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-3 flex flex-wrap gap-4 text-sm text-gray-600">
            @foreach ($veterinarians as $vet)
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full" style="background-color: {{ $vet->color }}"></span>{{ $vet->name }}
                </span>
            @endforeach
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-gray-400"></span>Atendida</span>
        </div>

        <x-card>
            <div id="calendar"
                 data-events-url="{{ route('appointments.events') }}"
                 data-create-url="{{ route('appointments.create') }}"
                 data-vet-filter="vet-filter"
                 data-now="{{ now()->format('Y-m-d\TH:i:s') }}"></div>
            <p class="mt-3 text-xs text-gray-500">Haz clic en un espacio vacío para crear una cita ese día, o en una cita para ver el detalle.</p>
        </x-card>
    </div>

    @push('head')
        @vite('resources/js/calendar.js')
    @endpush
</x-app-layout>
