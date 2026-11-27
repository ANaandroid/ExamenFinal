<x-app-layout>
    <x-slot name="title">Registrar vacuna</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Carnet de {{ $pet->name }}: nueva dosis</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" action="{{ route('vaccinations.store', $pet) }}">
                @include('vaccinations._form')
            </form>
        </x-card>
    </div>
</x-app-layout>
