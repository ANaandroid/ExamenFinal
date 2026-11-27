<x-app-layout>
    <x-slot name="title">Servicios</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Servicios y precios</h2>
        <x-link-button :href="route('services.create')">+ Nuevo servicio</x-link-button>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Servicio</th>
                            <th class="px-6 py-3 text-right">Precio</th>
                            <th class="px-6 py-3 text-center">Duración</th>
                            <th class="px-6 py-3 text-center">Citas</th>
                            <th class="px-6 py-3 text-center">Estado</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($services as $service)
                            <tr @class(['opacity-60' => ! $service->active])>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-gray-800">{{ $service->name }}</p>
                                    <p class="text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($service->description, 80) }}</p>
                                </td>
                                <td class="px-6 py-3 text-right font-medium">{{ money($service->price) }}</td>
                                <td class="px-6 py-3 text-center">{{ $service->duration_minutes }} min</td>
                                <td class="px-6 py-3 text-center">{{ $service->appointments_count }}</td>
                                <td class="px-6 py-3 text-center">
                                    <span class="rounded-full px-2 py-0.5 text-xs {{ $service->active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $service->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('services.edit', $service) }}" class="text-indigo-600 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('services.destroy', $service) }}" class="inline" onsubmit="return confirm('¿Eliminar este servicio?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="ms-3 text-red-600 hover:underline">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">
                                <x-empty-state icon="tag" title="Aún no hay servicios" message="Crea los servicios con su precio y duración para poder reservar citas.">
                                    <x-link-button :href="route('services.create')"><x-icon name="plus" class="h-4 w-4" /> Nuevo servicio</x-link-button>
                                </x-empty-state>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>
