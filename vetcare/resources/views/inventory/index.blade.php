@use('App\Enums\ProductType')

<x-app-layout>
    <x-slot name="title">Inventario</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inventario y farmacia</h2>
        @can('create', App\Models\Product::class)
            <x-link-button :href="route('products.create')">+ Nuevo producto</x-link-button>
        @endcan
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            <x-text-input name="search" :value="request('search')" placeholder="Buscar producto…" class="w-full sm:w-72" />
            <x-select name="type">
                <option value="">Todos los tipos</option>
                @foreach (ProductType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </x-select>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="low_stock" value="1" class="rounded text-indigo-600" @checked(request()->boolean('low_stock'))> Solo stock bajo
            </label>
            <x-secondary-button type="submit">Filtrar</x-secondary-button>
        </form>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Producto</th>
                            <th class="px-6 py-3">Tipo</th>
                            <th class="px-6 py-3 text-right">Precio</th>
                            <th class="px-6 py-3 text-right">Stock</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($products as $product)
                            <tr @class(['opacity-60' => ! $product->active])>
                                <td class="px-6 py-3 font-medium text-gray-800">{{ $product->name }} @unless ($product->active)<span class="text-xs text-gray-400">(inactivo)</span>@endunless</td>
                                <td class="px-6 py-3 text-gray-600">{{ $product->type->label() }}</td>
                                <td class="px-6 py-3 text-right">{{ money($product->sale_price) }}</td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    <span @class(['font-semibold', 'text-red-600' => $product->isLowStock()])>{{ (float) $product->stock() }}</span>
                                    <span class="text-gray-500">{{ $product->unit }}</span>
                                </td>
                                <td class="px-6 py-3 text-right"><a href="{{ route('products.show', $product) }}" class="text-indigo-600 hover:underline">Ver</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5">
                                <x-empty-state icon="archive" title="No hay productos" message="Registra medicamentos, vacunas e insumos para controlar su stock.">
                                    @can('create', App\Models\Product::class)
                                        <x-link-button :href="route('products.create')"><x-icon name="plus" class="h-4 w-4" /> Nuevo producto</x-link-button>
                                    @endcan
                                </x-empty-state>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
        <div class="mt-4">{{ $products->links() }}</div>
    </div>
</x-app-layout>
