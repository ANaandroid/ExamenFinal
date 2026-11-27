<x-app-layout>
    <x-slot name="title">Cuentas por cobrar</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Caja</h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('billing._tabs')

        <x-card title="Clientes con cargos pendientes" :padding="false">
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($clients as $client)
                    <li>
                        <a href="{{ route('charges.client', $client) }}" class="flex items-center justify-between px-6 py-3 hover:bg-gray-50">
                            <span class="font-medium text-gray-800">{{ $client->full_name }}</span>
                            <span class="text-gray-600">{{ $client->pending_count }} cargo(s) · <strong>{{ money($client->pending_total) }}</strong></span>
                        </a>
                    </li>
                @empty
                    <li>
                        <x-empty-state icon="check-circle" title="No hay cargos pendientes" message="Las citas atendidas generan su cargo automáticamente.">
                            <x-link-button variant="secondary" :href="route('counter-sale.create')">Venta de mostrador</x-link-button>
                        </x-empty-state>
                    </li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-app-layout>
