@use('App\Enums\StockMovementType')

<x-app-layout>
    <x-slot name="title">{{ $product->name }}</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $product->name }}</h2>
            <p class="text-sm text-gray-500">{{ $product->type->label() }} · {{ money($product->sale_price) }} por {{ $product->unit }}</p>
        </div>
        <div class="flex gap-2">
            <x-link-button variant="secondary" :href="route('products.index')">Volver</x-link-button>
            @can('update', $product)
                <x-link-button :href="route('products.edit', $product)">Editar</x-link-button>
            @endcan
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <x-card title="Stock">
                <p @class(['text-3xl font-bold', 'text-red-600' => $stock <= (float) $product->min_stock, 'text-gray-800' => $stock > (float) $product->min_stock])>
                    {{ (float) $stock }} <span class="text-base font-normal text-gray-500">{{ $product->unit }}</span>
                </p>
                <p class="text-sm text-gray-500">Mínimo: {{ (float) $product->min_stock }}</p>
            </x-card>

            @can('moveStock', $product)
                <x-card title="Registrar movimiento">
                    <form method="POST" action="{{ route('products.movements.store', $product) }}" class="space-y-3" x-data="{ type: @js(old('type', StockMovementType::Entry->value)) }">
                        @csrf
                        <div>
                            <x-input-label for="type" value="Tipo" />
                            <x-select id="type" name="type" x-model="type" class="mt-1 block w-full">
                                @foreach (StockMovementType::cases() as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>
                        <div>
                            <x-input-label for="quantity" value="Cantidad" />
                            <x-text-input id="quantity" name="quantity" type="number" step="0.01" class="mt-1 block w-full" :value="old('quantity')" required />
                            <p class="mt-1 text-xs text-gray-500" x-show="type === @js(StockMovementType::Adjustment->value)">En un ajuste usa un número negativo para restar (faltante) o positivo para sumar.</p>
                            <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="product_batch_id" value="Lote (opcional)" />
                            <x-select id="product_batch_id" name="product_batch_id" class="mt-1 block w-full">
                                <option value="">Sin lote</option>
                                @foreach ($batches as $batch)
                                    <option value="{{ $batch->id }}" @selected(old('product_batch_id') == $batch->id)>{{ $batch->label() }} · {{ (float) $batch->stock() }}</option>
                                @endforeach
                            </x-select>
                            <x-input-error :messages="$errors->get('product_batch_id')" class="mt-2" />
                        </div>
                        <div class="grid grid-cols-2 gap-2" x-show="type === @js(StockMovementType::Entry->value)">
                            <div>
                                <x-input-label for="new_batch_number" value="o lote nuevo" />
                                <x-text-input id="new_batch_number" name="new_batch_number" class="mt-1 block w-full" :value="old('new_batch_number')" />
                            </div>
                            <div>
                                <x-input-label for="new_batch_expires_at" value="Vence" />
                                <x-text-input id="new_batch_expires_at" name="new_batch_expires_at" type="date" class="mt-1 block w-full" :value="old('new_batch_expires_at')" />
                            </div>
                            <x-input-error :messages="array_merge($errors->get('new_batch_number'), $errors->get('new_batch_expires_at'))" class="col-span-2" />
                        </div>
                        <div>
                            <x-input-label for="reason" value="Motivo" />
                            <x-text-input id="reason" name="reason" class="mt-1 block w-full" :value="old('reason')" placeholder="Compra a proveedor, merma, conteo…" required />
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        </div>
                        <x-primary-button class="w-full justify-center">Registrar</x-primary-button>
                    </form>
                </x-card>
            @endcan
        </div>

        <div class="space-y-6 lg:col-span-2">
            <x-card title="Lotes" :padding="false">
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($batches as $batch)
                        <li class="flex justify-between px-6 py-3">
                            <span>{{ $batch->label() }}</span>
                            <span @class(['text-red-600' => $batch->isExpired()])>{{ (float) $batch->stock() }} {{ $product->unit }}{{ $batch->isExpired() ? ' · vencido' : '' }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-4 text-gray-500">Sin lotes registrados.</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card title="Movimientos" :padding="false">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Fecha</th>
                                <th class="px-6 py-3">Tipo</th>
                                <th class="px-6 py-3 text-right">Cantidad</th>
                                <th class="px-6 py-3">Motivo</th>
                                <th class="px-6 py-3">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="px-6 py-3 whitespace-nowrap">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-6 py-3">{{ $movement->type->label() }}</td>
                                    <td @class(['px-6 py-3 text-right font-medium', 'text-green-700' => $movement->quantity > 0, 'text-red-600' => $movement->quantity < 0])>
                                        {{ $movement->quantity > 0 ? '+' : '' }}{{ (float) $movement->quantity }}
                                    </td>
                                    <td class="px-6 py-3">{{ $movement->reason }}{{ $movement->batch ? ' · '.$movement->batch->batch_number : '' }}</td>
                                    <td class="px-6 py-3 text-gray-600">{{ $movement->user?->name ?? 'Sistema' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">Sin movimientos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
            <div>{{ $movements->links() }}</div>
        </div>
    </div>
</x-app-layout>
