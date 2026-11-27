@use('App\Enums\UserRole')

@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5" x-data="{ role: @js(old('role', $role?->value)) }">
    <div>
        <x-input-label for="name" value="Nombre completo *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $member->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="role" value="Rol *" />
        <x-select id="role" name="role" class="mt-1 block w-full" x-model="role" required>
            <option value="">Selecciona…</option>
            @foreach (UserRole::staff() as $option)
                <option value="{{ $option->value }}" @selected(old('role', $role?->value) === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="email" value="Correo electrónico *" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $member->email)" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="phone" value="Teléfono" />
        <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $member->phone)" />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="password" :value="$member->exists ? 'Nueva contraseña (opcional)' : 'Contraseña *'" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="! $member->exists" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="password_confirmation" value="Confirmar contraseña" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
    </div>

    <template x-if="role === @js(UserRole::Veterinarian->value)">
        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-5 rounded-md bg-indigo-50 p-4">
            <div>
                <x-input-label for="license_number" value="Colegiatura (C.M.V.P.)" />
                <x-text-input id="license_number" name="license_number" class="mt-1 block w-full" :value="old('license_number', $profile->license_number)" />
                <x-input-error :messages="$errors->get('license_number')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="specialty" value="Especialidad" />
                <x-text-input id="specialty" name="specialty" class="mt-1 block w-full" :value="old('specialty', $profile->specialty)" />
                <x-input-error :messages="$errors->get('specialty')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="color" value="Color en la agenda" />
                <input id="color" name="color" type="color" class="mt-1 block h-10 w-full rounded-md border-gray-300" value="{{ old('color', $profile->color) }}">
                <x-input-error :messages="$errors->get('color')" class="mt-2" />
            </div>
        </div>
    </template>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" class="rounded text-indigo-600 focus:ring-indigo-500" @checked(old('active', $member->active))>
            <span class="text-sm">Activo (puede iniciar sesión)</span>
        </label>
        <x-input-error :messages="$errors->get('active')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <x-link-button variant="secondary" :href="route('staff.index')">Cancelar</x-link-button>
    <x-primary-button>Guardar</x-primary-button>
</div>
