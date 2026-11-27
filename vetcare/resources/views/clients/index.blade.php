<x-app-layout>
    <x-slot name="title">Clientes</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Clientes</h2>
        @can('create', App\Models\Client::class)
            <x-link-button :href="route('clients.create')">+ Nuevo cliente</x-link-button>
        @endcan
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="mb-4 flex gap-2">
            <x-text-input name="search" :value="request('search')" placeholder="Buscar por nombre, documento, teléfono o correo…" class="w-full sm:w-96" />
            <x-secondary-button type="submit">Buscar</x-secondary-button>
        </form>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Cliente</th>
                            <th class="px-6 py-3">Documento</th>
                            <th class="px-6 py-3">Contacto</th>
                            <th class="px-6 py-3 text-center">Mascotas</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($clients as $client)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 font-medium text-gray-800">
                                    <a href="{{ route('clients.show', $client) }}" class="hover:text-indigo-600">{{ $client->full_name }}</a>
                                    @if ($client->user_id)
                                        <span class="ms-1 rounded bg-indigo-50 px-1.5 py-0.5 text-xs text-indigo-700">portal</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-gray-600">{{ $client->document_number ?? '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">
                                    <div>{{ $client->phone }}</div>
                                    <div class="text-xs text-gray-400">{{ $client->email }}</div>
                                </td>
                                <td class="px-6 py-3 text-center">{{ $client->pets_count }}</td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('clients.show', $client) }}" class="text-indigo-600 hover:underline">Ver</a>
                                    @can('update', $client)
                                        <a href="{{ route('clients.edit', $client) }}" class="ms-3 text-gray-600 hover:underline">Editar</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">
                                <x-empty-state icon="users" title="No se encontraron clientes" :message="request('search') ? 'Prueba con otro nombre, documento o teléfono.' : 'Registra al primer dueño para agregar sus mascotas.'">
                                    @can('create', App\Models\Client::class)
                                        <x-link-button :href="route('clients.create')"><x-icon name="plus" class="h-4 w-4" /> Nuevo cliente</x-link-button>
                                    @endcan
                                </x-empty-state>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="mt-4">{{ $clients->links() }}</div>
    </div>
</x-app-layout>
