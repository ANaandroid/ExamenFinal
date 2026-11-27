@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div>
        <x-input-label for="first_name" value="Nombres *" />
        <x-text-input id="first_name" name="first_name" class="mt-1 block w-full" :value="old('first_name', $client->first_name)" required autofocus />
        <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="last_name" value="Apellidos *" />
        <x-text-input id="last_name" name="last_name" class="mt-1 block w-full" :value="old('last_name', $client->last_name)" required />
        <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="document_number" value="DNI / Documento" />
        <x-text-input id="document_number" name="document_number" class="mt-1 block w-full" :value="old('document_number', $client->document_number)" />
        <x-input-error :messages="$errors->get('document_number')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="phone" value="Teléfono *" />
        <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $client->phone)" required />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="email" value="Correo electrónico" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $client->email)" />
        <p class="mt-1 text-xs text-gray-500">Si el cliente luego crea su cuenta con este correo, se vinculará automáticamente.</p>
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="address" value="Dirección" />
        <x-text-input id="address" name="address" class="mt-1 block w-full" :value="old('address', $client->address)" />
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notas" />
        <x-textarea id="notes" name="notes" class="mt-1 block w-full">{{ old('notes', $client->notes) }}</x-textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <x-link-button variant="secondary" :href="$client->exists ? route('clients.show', $client) : route('clients.index')">Cancelar</x-link-button>
    <x-primary-button>Guardar</x-primary-button>
</div>
