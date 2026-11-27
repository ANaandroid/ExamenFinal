@use('App\Enums\VaccinationType')

@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5" x-data="{ finalDose: @js((bool) old('final_dose', $vaccination->exists && ! $vaccination->next_dose_at)) }">
    <div>
        <x-input-label for="type" value="Tipo *" />
        <x-select id="type" name="type" class="mt-1 block w-full" required>
            @foreach (VaccinationType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $vaccination->type?->value) === $type->value)>
                    {{ $type->label() }} (refuerzo cada {{ $type->defaultIntervalMonths() }} meses)
                </option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="name" value="Nombre *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $vaccination->name)" placeholder="Ej. Antirrábica, Séxtuple, Praziquantel" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="applied_at" value="Fecha de aplicación *" />
        <x-text-input id="applied_at" name="applied_at" type="date" class="mt-1 block w-full" :value="old('applied_at', $vaccination->applied_at?->toDateString())" required />
        <x-input-error :messages="$errors->get('applied_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="batch_number" value="Lote" />
        <x-text-input id="batch_number" name="batch_number" class="mt-1 block w-full" :value="old('batch_number', $vaccination->batch_number)" />
        <x-input-error :messages="$errors->get('batch_number')" class="mt-2" />
    </div>
    <div x-show="!finalDose">
        <x-input-label for="next_dose_at" value="Próxima dosis" />
        <x-text-input id="next_dose_at" name="next_dose_at" type="date" class="mt-1 block w-full" ::disabled="finalDose" :value="old('next_dose_at', $vaccination->next_dose_at?->toDateString())" />
        <p class="mt-1 text-xs text-gray-500">Si la dejas vacía, se calcula según el tipo.</p>
        <x-input-error :messages="$errors->get('next_dose_at')" class="mt-2" />
    </div>
    <div class="flex items-center">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="final_dose" value="0">
            <input type="checkbox" name="final_dose" value="1" x-model="finalDose" class="rounded text-indigo-600 focus:ring-indigo-500">
            <span class="text-sm">Dosis final (sin refuerzo)</span>
        </label>
    </div>
    @isset($products)
        @php
            $productOptions = $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'stock' => (float) $p->stock(),
                'batches' => $p->batches->map(fn ($b) => ['id' => $b->id, 'label' => $b->label().' · '.(float) $b->stock()])->values(),
            ])->values();
        @endphp
        <div class="sm:col-span-2 grid grid-cols-1 gap-5 rounded-md bg-gray-50 p-4 sm:grid-cols-2"
             x-data="{ products: @js($productOptions), productId: @js((string) old('product_id', '')), batchId: @js((string) old('product_batch_id', '')),
                       get batches() { return this.products.find(p => String(p.id) === this.productId)?.batches ?? [] } }">
            <div>
                <x-input-label for="product_id" value="Producto del inventario (opcional)" />
                <select id="product_id" name="product_id" x-model="productId" @change="batchId = ''" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <option value="">No descontar del inventario</option>
                    <template x-for="p in products" :key="p.id">
                        <option :value="String(p.id)" x-text="`${p.name} (stock: ${p.stock})`" :disabled="p.stock <= 0" :selected="String(p.id) === productId"></option>
                    </template>
                </select>
                <p class="mt-1 text-xs text-gray-500">Se descuenta 1 unidad al guardar.</p>
                <x-input-error :messages="$errors->get('product_id')" class="mt-2" />
                <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
            </div>
            <div x-show="batches.length > 0">
                <x-input-label for="product_batch_id" value="Lote" />
                <select id="product_batch_id" name="product_batch_id" x-model="batchId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <option value="">Sin lote</option>
                    <template x-for="b in batches" :key="b.id">
                        <option :value="String(b.id)" x-text="b.label" :selected="String(b.id) === batchId"></option>
                    </template>
                </select>
                <x-input-error :messages="$errors->get('product_batch_id')" class="mt-2" />
            </div>
        </div>
    @endisset

    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notas" />
        <x-textarea id="notes" name="notes" class="mt-1 block w-full">{{ old('notes', $vaccination->notes) }}</x-textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <x-link-button variant="secondary" :href="route('pets.show', $pet)">Cancelar</x-link-button>
    <x-primary-button>Guardar</x-primary-button>
</div>
