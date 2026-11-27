<x-app-layout>
    <x-slot name="title">Nuevo servicio</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nuevo servicio</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" action="{{ route('services.store') }}">
                @include('services._form')
            </form>
        </x-card>
    </div>
</x-app-layout>
