<x-app-layout>
    <x-slot name="title">Comprobantes</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Caja</h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('billing._tabs')

        <form method="GET" class="mb-4 flex gap-2">
            <x-text-input name="search" :value="request('search')" placeholder="Cliente o número…" class="w-full sm:w-72" />
            <x-secondary-button type="submit">Buscar</x-secondary-button>
        </form>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Comprobante</th>
                            <th class="px-6 py-3">Fecha</th>
                            <th class="px-6 py-3">Cliente</th>
                            <th class="px-6 py-3 text-right">Total</th>
                            <th class="px-6 py-3">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($invoices as $invoice)
                            @php($status = $invoice->status())
                            <tr>
                                <td class="px-6 py-3"><a href="{{ route('invoices.show', $invoice) }}" class="font-medium text-indigo-600 hover:underline">{{ $invoice->code() }}</a></td>
                                <td class="px-6 py-3 whitespace-nowrap">{{ $invoice->issued_at->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-3">{{ $invoice->customer_name }}</td>
                                <td class="px-6 py-3 text-right">{{ money($invoice->total) }}</td>
                                <td class="px-6 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $status->badgeClasses() }}">{{ $status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5">
                                <x-empty-state icon="banknotes" title="Aún no hay comprobantes" message="Emite uno desde las cuentas por cobrar o con una venta de mostrador.">
                                    <x-link-button :href="route('charges.index')">Ver cuentas por cobrar</x-link-button>
                                </x-empty-state>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </div>
</x-app-layout>
