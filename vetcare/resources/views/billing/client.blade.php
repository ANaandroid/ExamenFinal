<x-app-layout>
    <x-slot name="title">Cuenta de {{ $client->full_name }}</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Cuenta de {{ $client->full_name }}</h2>
        <x-link-button variant="secondary" :href="route('charges.index')">Volver</x-link-button>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('invoices.store') }}" class="lg:col-span-2"
              x-data="{ selected: @js($charges->pluck('id')->map(fn ($id) => (string) $id)), totals: @js($charges->mapWithKeys(fn ($c) => [$c->id => (float) $c->total])), discount: 0,
                        get subtotal() { return this.selected.reduce((sum, id) => sum + (this.totals[id] ?? 0), 0) } }">
            @csrf
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <x-card title="Cargos pendientes" :padding="false">
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($charges as $charge)
                        <li class="flex items-center gap-3 px-6 py-3">
                            <input type="checkbox" name="charge_ids[]" value="{{ $charge->id }}" x-model="selected" class="rounded text-indigo-600">
                            <span class="flex-1">{{ $charge->description }} <span class="text-gray-500">× {{ (float) $charge->quantity }}</span></span>
                            <span class="font-medium">{{ money($charge->total) }}</span>
                            @can('delete', $charge)
                                <button type="submit" form="delete-charge-{{ $charge->id }}" class="text-xs text-red-600 hover:underline">Quitar</button>
                            @endcan
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-gray-500">Este cliente no tiene cargos pendientes.</li>
                    @endforelse
                </ul>
                @if ($charges->isNotEmpty())
                    <div class="space-y-3 border-t border-gray-100 px-6 py-4 text-sm">
                        <div class="flex items-center justify-between">
                            <x-input-label for="discount" value="Descuento" />
                            <x-text-input id="discount" name="discount" type="number" step="0.01" min="0" x-model.number="discount" class="w-32 text-right" />
                        </div>
                        <div class="flex justify-between text-base font-semibold">
                            <span>Total</span>
                            <span>{{ config('vetcare.currency') }} <span x-text="Math.max(subtotal - (discount || 0), 0).toFixed(2)"></span></span>
                        </div>
                        <x-input-error :messages="array_merge($errors->get('charge_ids'), $errors->get('discount'))" />
                        <x-primary-button class="w-full justify-center" x-bind:disabled="selected.length === 0">Emitir comprobante</x-primary-button>
                    </div>
                @endif
            </x-card>
        </form>

        @foreach ($charges as $charge)
            <form id="delete-charge-{{ $charge->id }}" method="POST" action="{{ route('charges.destroy', $charge) }}" class="hidden" onsubmit="return confirm('¿Quitar este cargo?')">
                @csrf
                @method('DELETE')
            </form>
        @endforeach

        @can('create', App\Models\Charge::class)
            <x-card title="Agregar producto usado o vendido">
                <form method="POST" action="{{ route('charges.store', $client) }}" class="space-y-3">
                    @csrf
                    <div>
                        <x-input-label for="product_id" value="Producto" />
                        <x-select id="product_id" name="product_id" class="mt-1 block w-full" required>
                            <option value="">Selecciona…</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @disabled($product->stock() <= 0)>{{ $product->name }} · {{ money($product->sale_price) }} (stock {{ (float) $product->stock() }})</option>
                            @endforeach
                        </x-select>
                        <x-input-error :messages="$errors->get('product_id')" class="mt-2" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="quantity" value="Cantidad" />
                            <x-text-input id="quantity" name="quantity" type="number" step="0.01" min="0.01" value="1" class="mt-1 block w-full" required />
                        </div>
                        <div>
                            <x-input-label for="pet_id" value="Mascota" />
                            <x-select id="pet_id" name="pet_id" class="mt-1 block w-full">
                                <option value="">—</option>
                                @foreach ($client->pets as $pet)
                                    <option value="{{ $pet->id }}">{{ $pet->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('quantity')" />
                    <x-secondary-button type="submit" class="w-full justify-center">Agregar a la cuenta</x-secondary-button>
                </form>
            </x-card>
        @endcan
    </div>
</x-app-layout>
