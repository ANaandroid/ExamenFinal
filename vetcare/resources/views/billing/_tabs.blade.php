@php
    $tabs = [
        ['route' => 'cash.index', 'label' => 'Caja del día'],
        ['route' => 'charges.index', 'label' => 'Cuentas por cobrar'],
        ['route' => 'counter-sale.create', 'label' => 'Venta de mostrador'],
        ['route' => 'invoices.index', 'label' => 'Comprobantes'],
    ];
@endphp
<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-gray-200 text-sm">
    @foreach ($tabs as $tab)
        <a href="{{ route($tab['route']) }}" @class([
            'whitespace-nowrap border-b-2 px-4 py-2',
            'border-indigo-600 font-semibold text-indigo-700' => request()->routeIs(str_replace('.index', '.*', $tab['route'])) || request()->routeIs($tab['route']),
            'border-transparent text-gray-600 hover:text-gray-800' => ! (request()->routeIs(str_replace('.index', '.*', $tab['route'])) || request()->routeIs($tab['route'])),
        ])>{{ $tab['label'] }}</a>
    @endforeach
</nav>
