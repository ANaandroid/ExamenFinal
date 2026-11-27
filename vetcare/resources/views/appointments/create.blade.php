<x-app-layout>
    <x-slot name="title">Reservar cita</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reservar cita</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" action="{{ route('appointments.store') }}">
                @include('appointments._form')
            </form>
        </x-card>
    </div>
</x-app-layout>
