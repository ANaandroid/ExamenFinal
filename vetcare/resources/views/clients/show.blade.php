<x-app-layout>
    <x-slot name="title">{{ $client->full_name }}</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $client->full_name }}</h2>
            <p class="text-sm text-gray-500">Cliente desde {{ $client->created_at->translatedFormat('F Y') }}</p>
        </div>
        <div class="flex gap-2">
            @can('update', $client)
                <x-link-button variant="secondary" :href="route('clients.edit', $client)">Editar</x-link-button>
            @endcan
            <x-link-button :href="route('pets.create', ['client_id' => $client->id])">+ Agregar mascota</x-link-button>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card title="Datos de contacto">
            <dl class="space-y-3 text-sm">
                <div><dt class="text-gray-500">Documento</dt><dd class="font-medium">{{ $client->document_number ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Teléfono</dt><dd class="font-medium">{{ $client->phone }}</dd></div>
                <div><dt class="text-gray-500">Correo</dt><dd class="font-medium">{{ $client->email ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Dirección</dt><dd class="font-medium">{{ $client->address ?? '—' }}</dd></div>
                <div>
                    <dt class="text-gray-500">Acceso al portal</dt>
                    <dd class="font-medium">{{ $client->user ? 'Sí ('.$client->user->email.')' : 'No' }}</dd>
                </div>
                @if ($client->notes)
                    <div><dt class="text-gray-500">Notas</dt><dd>{{ $client->notes }}</dd></div>
                @endif
            </dl>
        </x-card>

        <div class="lg:col-span-2 space-y-6">
            <div>
                <h3 class="mb-3 font-semibold text-gray-800">Mascotas ({{ $client->pets->count() }})</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                    @forelse ($client->pets as $pet)
                        @include('pets._card', ['pet' => $pet])
                    @empty
                        <p class="col-span-full rounded-lg bg-white p-6 text-center text-gray-500 shadow-sm">Sin mascotas registradas.</p>
                    @endforelse
                </div>
            </div>

            <x-card title="Últimas citas" :padding="false">
                @include('appointments._mini-list', ['appointments' => $appointments, 'showPet' => true])
            </x-card>
        </div>
    </div>
</x-app-layout>
