<x-app-layout>
    <x-slot name="title">Editar {{ $pet->name }}</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar: {{ $pet->name }}</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <x-card>
            <form method="POST" action="{{ route('pets.update', $pet) }}" enctype="multipart/form-data">
                @method('PUT')
                @include('pets._form')
            </form>
        </x-card>

        @can('delete', $pet)
            <x-card title="Eliminar mascota">
                <form method="POST" action="{{ route('pets.destroy', $pet) }}" onsubmit="return confirm('¿Eliminar a {{ $pet->name }}?')">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Eliminar</x-danger-button>
                </form>
            </x-card>
        @endcan
    </div>
</x-app-layout>
