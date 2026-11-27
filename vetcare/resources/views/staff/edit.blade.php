<x-app-layout>
    <x-slot name="title">Editar personal</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar: {{ $member->name }}</h2>
        @can('manageSchedule', $member)
            <x-link-button variant="secondary" :href="route('staff.schedule.edit', $member)">Horario</x-link-button>
        @endcan
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" action="{{ route('staff.update', $member) }}">
                @method('PUT')
                @include('staff._form')
            </form>
        </x-card>
    </div>
</x-app-layout>
