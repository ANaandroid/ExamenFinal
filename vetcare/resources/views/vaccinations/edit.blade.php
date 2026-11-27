<x-app-layout>
    <x-slot name="title">Editar vacuna</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Carnet de {{ $pet->name }}: {{ $vaccination->name }}</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <x-card>
            <form method="POST" action="{{ route('vaccinations.update', $vaccination) }}">
                @method('PUT')
                @include('vaccinations._form')
            </form>
        </x-card>

        @can('delete', $vaccination)
            <x-card title="Eliminar registro">
                <form method="POST" action="{{ route('vaccinations.destroy', $vaccination) }}"
                      onsubmit="return confirm('¿Eliminar este registro del carnet?')">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Eliminar</x-danger-button>
                </form>
            </x-card>
        @endcan
    </div>
</x-app-layout>
