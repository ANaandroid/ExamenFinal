<x-app-layout>
    <x-slot name="title">Editar consulta</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Editar consulta: {{ $record->pet->name }} · {{ $record->visit_date->format('d/m/Y') }}
        </h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" enctype="multipart/form-data" action="{{ route('medical-records.update', $record) }}">
                @method('PUT')
                @include('medical-records._form', ['submitLabel' => 'Guardar cambios'])
            </form>
        </x-card>
    </div>
</x-app-layout>
