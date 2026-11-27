@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div class="sm:col-span-2">
        <x-input-label for="name" value="Nombre *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $service->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="description" value="Descripción" />
        <x-textarea id="description" name="description" class="mt-1 block w-full">{{ old('description', $service->description) }}</x-textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="price" value="Precio ({{ config('vetcare.currency') }}) *" />
        <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('price', $service->price)" required />
        <x-input-error :messages="$errors->get('price')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="duration_minutes" value="Duración (minutos) *" />
        <x-text-input id="duration_minutes" name="duration_minutes" type="number" step="15" min="15" max="480" class="mt-1 block w-full" :value="old('duration_minutes', $service->duration_minutes)" required />
        <p class="mt-1 text-xs text-gray-500">Define cuánto tiempo ocupa en la agenda.</p>
        <x-input-error :messages="$errors->get('duration_minutes')" class="mt-2" />
    </div>
    <label class="inline-flex items-center gap-2">
        <input type="hidden" name="active" value="0">
        <input type="checkbox" name="active" value="1" class="rounded text-indigo-600 focus:ring-indigo-500" @checked(old('active', $service->active))>
        <span class="text-sm">Activo (disponible para reservar)</span>
    </label>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <x-link-button variant="secondary" :href="route('services.index')">Cancelar</x-link-button>
    <x-primary-button>Guardar</x-primary-button>
</div>
