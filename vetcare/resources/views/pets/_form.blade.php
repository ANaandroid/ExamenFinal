@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    @if (auth()->user()->isFrontDesk() || (auth()->user()->isStaff() && ! $pet->exists))
        <div class="sm:col-span-2">
            <x-input-label for="client_id" value="Dueño *" />
            <x-select id="client_id" name="client_id" class="mt-1 block w-full" required>
                <option value="">Selecciona el dueño…</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id', $pet->client_id) == $client->id)>
                        {{ $client->last_name }}, {{ $client->first_name }}{{ $client->document_number ? ' — '.$client->document_number : '' }}
                    </option>
                @endforeach
            </x-select>
            @can('create', App\Models\Client::class)
                <p class="mt-1 text-xs text-gray-500">¿No está en la lista? <a href="{{ route('clients.create') }}" class="text-indigo-600 hover:underline">Registra primero al cliente</a>.</p>
            @endcan
            <x-input-error :messages="$errors->get('client_id')" class="mt-2" />
        </div>
    @endif

    <div>
        <x-input-label for="name" value="Nombre *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $pet->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="species" value="Especie *" />
        <x-select id="species" name="species" class="mt-1 block w-full" required>
            <option value="">Selecciona…</option>
            @foreach (\App\Enums\PetSpecies::cases() as $species)
                <option value="{{ $species->value }}" @selected(old('species', $pet->species?->value) === $species->value)>{{ $species->label() }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('species')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="breed" value="Raza" />
        <x-text-input id="breed" name="breed" class="mt-1 block w-full" :value="old('breed', $pet->breed)" />
        <x-input-error :messages="$errors->get('breed')" class="mt-2" />
    </div>
    <div>
        <x-input-label value="Sexo *" />
        <div class="mt-2 flex gap-6">
            @foreach (\App\Enums\PetSex::cases() as $sex)
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="sex" value="{{ $sex->value }}" class="text-indigo-600 focus:ring-indigo-500" @checked(old('sex', $pet->sex?->value) === $sex->value)>
                    <span class="text-sm">{{ $sex->label() }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('sex')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="birth_date" value="Fecha de nacimiento (aprox.)" />
        <x-text-input id="birth_date" name="birth_date" type="date" class="mt-1 block w-full" :value="old('birth_date', $pet->birth_date?->format('Y-m-d'))" max="{{ today()->format('Y-m-d') }}" />
        <x-input-error :messages="$errors->get('birth_date')" class="mt-2" />
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <x-input-label for="weight" value="Peso (kg)" />
            <x-text-input id="weight" name="weight" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('weight', $pet->weight)" />
            <x-input-error :messages="$errors->get('weight')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="color" value="Color" />
            <x-text-input id="color" name="color" class="mt-1 block w-full" :value="old('color', $pet->color)" />
            <x-input-error :messages="$errors->get('color')" class="mt-2" />
        </div>
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="allergies" value="Alergias" />
        <x-text-input id="allergies" name="allergies" class="mt-1 block w-full" :value="old('allergies', $pet->allergies)" placeholder="Ej. penicilina, pollo…" />
        <x-input-error :messages="$errors->get('allergies')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Observaciones" />
        <x-textarea id="notes" name="notes" class="mt-1 block w-full">{{ old('notes', $pet->notes) }}</x-textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="photo" value="Foto" />
        <input id="photo" name="photo" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-600 file:me-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-indigo-700 hover:file:bg-indigo-100">
        <x-input-error :messages="$errors->get('photo')" class="mt-2" />
    </div>
    <div class="sm:col-span-2 flex flex-wrap gap-6">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="sterilized" value="0">
            <input type="checkbox" name="sterilized" value="1" class="rounded text-indigo-600 focus:ring-indigo-500" @checked(old('sterilized', $pet->sterilized))>
            <span class="text-sm">Esterilizado(a)</span>
        </label>
        @if (auth()->user()->isStaff() && $pet->exists)
            <label class="inline-flex items-center gap-2">
                <input type="hidden" name="deceased" value="0">
                <input type="checkbox" name="deceased" value="1" class="rounded text-gray-600 focus:ring-gray-500" @checked(old('deceased', $pet->deceased))>
                <span class="text-sm">Fallecido(a)</span>
            </label>
        @endif
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <x-link-button variant="secondary" :href="$pet->exists ? route('pets.show', $pet) : route('pets.index')">Cancelar</x-link-button>
    <x-primary-button>Guardar</x-primary-button>
</div>
