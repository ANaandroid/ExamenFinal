@use('App\Enums\ProductType')

@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div class="sm:col-span-2">
        <x-input-label for="name" value="Nombre *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $product->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="type" value="Tipo *" />
        <x-select id="type" name="type" class="mt-1 block w-full" required>
            @foreach (ProductType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $product->type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="unit" value="Unidad *" />
        <x-text-input id="unit" name="unit" class="mt-1 block w-full" :value="old('unit', $product->unit)" placeholder="unidad, tableta, frasco, ml" required />
        <x-input-error :messages="$errors->get('unit')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="sale_price" :value="'Precio de venta ('.config('vetcare.currency').') *'" />
        <x-text-input id="sale_price" name="sale_price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('sale_price', $product->sale_price)" required />
        <x-input-error :messages="$errors->get('sale_price')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="min_stock" value="Stock mínimo *" />
        <x-text-input id="min_stock" name="min_stock" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('min_stock', $product->min_stock)" required />
        <x-input-error :messages="$errors->get('min_stock')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" class="rounded text-indigo-600 focus:ring-indigo-500" @checked(old('active', $product->active))>
            <span class="text-sm">Activo</span>
        </label>
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <x-link-button variant="secondary" :href="route('products.index')">Cancelar</x-link-button>
    <x-primary-button>Guardar</x-primary-button>
</div>
