@use('App\Enums\PaymentMethod')

<x-app-layout>
    <x-slot name="title">Venta de mostrador</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Caja</h2>
    </x-slot>

    @php($productData = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->sale_price, 'stock' => (float) $p->stock()])->values())

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('billing._tabs')

        <form method="POST" action="{{ route('counter-sale.store') }}"
              x-data="{ products: @js($productData), lines: @js(old('lines', [['product_id' => '', 'quantity' => 1]])), discount: @js((float) old('discount', 0)),
                        price(id) { return this.products.find(p => String(p.id) === String(id))?.price ?? 0 },
                        get subtotal() { return this.lines.reduce((s, l) => s + this.price(l.product_id) * (parseFloat(l.quantity) || 0), 0) } }">
            @csrf
            <x-card title="Venta directa (sin cita)">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="client_id" value="Cliente registrado (opcional)" />
                        <x-select id="client_id" name="client_id" class="mt-1 block w-full">
                            <option value="">{{ config('vetcare.billing.walk_in_customer') }}</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->last_name }}, {{ $client->first_name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div>
                        <x-input-label for="customer_name" value="o nombre del comprador" />
                        <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full" :value="old('customer_name')" />
                    </div>
                </div>

                <h3 class="mt-6 font-semibold text-gray-800">Productos</h3>
                <x-input-error :messages="$errors->get('lines')" class="mt-2" />
                @foreach ($errors->get('lines.*') as $messages)
                    <x-input-error :messages="$messages" class="mt-1" />
                @endforeach
                <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                <template x-for="(line, index) in lines" :key="index">
                    <div class="mt-3 flex flex-wrap items-end gap-3">
                        <select :name="`lines[${index}][product_id]`" x-model="line.product_id" class="min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm" required>
                            <option value="">Selecciona…</option>
                            <template x-for="p in products" :key="p.id">
                                <option :value="String(p.id)" x-text="`${p.name} · ${p.price.toFixed(2)} (stock ${p.stock})`" :disabled="p.stock <= 0" :selected="String(p.id) === String(line.product_id)"></option>
                            </template>
                        </select>
                        <input type="number" step="0.01" min="0.01" :name="`lines[${index}][quantity]`" x-model="line.quantity" class="w-24 rounded-md border-gray-300 text-sm shadow-sm" required>
                        <span class="w-24 text-right text-sm" x-text="(price(line.product_id) * (parseFloat(line.quantity) || 0)).toFixed(2)"></span>
                        <button type="button" class="text-sm text-red-600 hover:underline" @click="lines.splice(index, 1)" x-show="lines.length > 1">Quitar</button>
                    </div>
                </template>
                <x-secondary-button type="button" class="mt-3" @click="lines.push({ product_id: '', quantity: 1 })" x-show="lines.length < {{ App\Http\Requests\CounterSaleRequest::MAX_LINES }}">+ Producto</x-secondary-button>

                <div class="mt-6 grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2">
                    <div class="space-y-3">
                        <div>
                            <x-input-label for="discount" value="Descuento" />
                            <x-text-input id="discount" name="discount" type="number" step="0.01" min="0" x-model.number="discount" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('discount')" class="mt-2" />
                        </div>
                        <p class="text-lg font-semibold">Total: {{ config('vetcare.currency') }} <span x-text="Math.max(subtotal - (discount || 0), 0).toFixed(2)"></span></p>
                    </div>
                    <div class="space-y-3 rounded-md bg-gray-50 p-3">
                        <x-wallet-info />
                        <p class="text-sm font-medium text-gray-700">Pago (opcional; puede ser parcial)</p>
                        <x-select name="payment_method" class="block w-full">
                            <option value="">Cobrar después</option>
                            @foreach (PaymentMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-text-input name="payment_amount" type="number" step="0.01" min="0" placeholder="Monto" class="block w-full" :value="old('payment_amount')" />
                        <x-text-input name="payment_reference" placeholder="N.º de operación" class="block w-full" :value="old('payment_reference')" />
                        <x-input-error :messages="array_merge($errors->get('payment_method'), $errors->get('payment_amount'), $errors->get('amount'))" />
                    </div>
                </div>

                <x-primary-button class="mt-6 w-full justify-center">Registrar venta</x-primary-button>
            </x-card>
        </form>
    </div>
</x-app-layout>
