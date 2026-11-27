<x-app-layout>
    <x-slot name="title">Editar cliente</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar cliente: {{ $client->full_name }}</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <x-card>
            <form method="POST" action="{{ route('clients.update', $client) }}">
                @method('PUT')
                @include('clients._form')
            </form>
        </x-card>

        @hasanyrole('admin|recepcionista')
            <x-card title="Eliminar cliente">
                <p class="text-sm text-gray-600">El cliente dejará de aparecer en el sistema. Su historial se conserva.</p>
                <form method="POST" action="{{ route('clients.destroy', $client) }}" class="mt-4"
                      onsubmit="return confirm('¿Eliminar a {{ $client->full_name }}?')">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Eliminar</x-danger-button>
                </form>
            </x-card>
        @endhasanyrole
    </div>
</x-app-layout>
