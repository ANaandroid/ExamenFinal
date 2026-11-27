<x-app-layout>
    <x-slot name="title">QR de {{ $pet->name }}</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight print:hidden">Código QR de {{ $pet->name }}</h2>
        <div class="flex gap-2 print:hidden">
            <x-link-button variant="secondary" :href="route('pets.show', $pet)">Volver</x-link-button>
            <x-primary-button type="button" onclick="window.print()">Imprimir</x-primary-button>
        </div>
    </x-slot>

    <div class="max-w-md mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <div class="flex flex-col items-center text-center">
                <p class="text-2xl font-bold">{{ $pet->name }}</p>
                <canvas id="pet-qr" data-url="{{ $publicUrl }}" class="mt-4" aria-label="Código QR de {{ $pet->name }}"></canvas>
                <p class="mt-2 text-sm text-gray-600">Si me encuentras, escanea este código.</p>
                <p class="mt-1 break-all text-xs text-gray-400">{{ $publicUrl }}</p>
            </div>
        </x-card>
        <p class="mt-4 text-sm text-gray-500 print:hidden">
            La página pública solo muestra el nombre, la foto, la especie y el teléfono del dueño.
        </p>
    </div>

    @vite('resources/js/pet-qr.js')
</x-app-layout>
