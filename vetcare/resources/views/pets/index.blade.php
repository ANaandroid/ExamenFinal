<x-app-layout>
    <x-slot name="title">Mascotas</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ auth()->user()->isClient() ? 'Mis mascotas' : 'Mascotas' }}</h2>
        <x-link-button :href="route('pets.create')">+ Registrar mascota</x-link-button>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="mb-4 flex flex-wrap gap-2">
            <x-text-input name="search" :value="request('search')" placeholder="{{ auth()->user()->isClient() ? 'Buscar mascota…' : 'Buscar mascota, raza o dueño…' }}" class="w-full sm:w-80" />
            <x-select name="species">
                <option value="">Todas las especies</option>
                @foreach (\App\Enums\PetSpecies::cases() as $species)
                    <option value="{{ $species->value }}" @selected(request('species') === $species->value)>{{ $species->label() }}</option>
                @endforeach
            </x-select>
            <x-secondary-button type="submit">Filtrar</x-secondary-button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse ($pets as $pet)
                <div>
                    @include('pets._card', ['pet' => $pet])
                    @unless (auth()->user()->isClient())
                        <p class="mt-1 ps-2 text-xs text-gray-500">Dueño: {{ $pet->client->full_name }}</p>
                    @endunless
                </div>
            @empty
                <x-card class="col-span-full">
                    <x-empty-state icon="heart" title="No se encontraron mascotas" :message="auth()->user()->isClient() ? 'Registra a tu mascota para reservar citas y ver su carnet.' : 'Prueba con otro filtro o registra una mascota.'">
                        <x-link-button :href="route('pets.create')"><x-icon name="plus" class="h-4 w-4" /> Registrar mascota</x-link-button>
                    </x-empty-state>
                </x-card>
            @endforelse
        </div>

        <div class="mt-6">{{ $pets->links() }}</div>
    </div>
</x-app-layout>
