<x-app-layout>
    <x-slot name="title">Citas</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ auth()->user()->isClient() ? 'Mis citas' : 'Citas' }}</h2>
        <div class="flex gap-2">
            @can('viewCalendar', \App\Models\Appointment::class)
                <x-link-button variant="secondary" :href="route('appointments.calendar')">Ver calendario</x-link-button>
            @endcan
            <x-link-button :href="route('appointments.create')">+ Nueva cita</x-link-button>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
            <div>
                <x-input-label for="search" value="Buscar" />
                <x-text-input id="search" name="search" :value="request('search')" placeholder="Mascota o dueño…" class="mt-1 w-56" />
            </div>
            <div>
                <x-input-label for="date" value="Fecha" />
                <x-text-input id="date" name="date" type="date" :value="request('date')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="status" value="Estado" />
                <x-select id="status" name="status" class="mt-1">
                    <option value="">Todos</option>
                    @foreach (\App\Enums\AppointmentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            @if (auth()->user()->isStaff())
                <div>
                    <x-input-label for="veterinarian_id" value="Veterinario" />
                    <x-select id="veterinarian_id" name="veterinarian_id" class="mt-1">
                        <option value="0">Todos</option>
                        @foreach ($veterinarians as $vet)
                            <option value="{{ $vet->id }}" @selected($vetFilter == $vet->id)>{{ $vet->name }}</option>
                        @endforeach
                    </x-select>
                </div>
            @endif
            <label class="mb-2 inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="history" value="1" class="rounded text-indigo-600" @checked(request()->boolean('history'))>
                Incluir pasadas
            </label>
            <x-secondary-button type="submit" class="mb-0.5">Filtrar</x-secondary-button>
        </form>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Fecha y hora</th>
                            <th class="px-6 py-3">Mascota</th>
                            <th class="px-6 py-3">Servicio</th>
                            <th class="px-6 py-3">Veterinario</th>
                            <th class="px-6 py-3">Estado</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($appointments as $a)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 whitespace-nowrap">
                                    <div class="font-medium text-gray-800">{{ ucfirst($a->starts_at->translatedFormat('D d/m/Y')) }}</div>
                                    <div class="text-gray-500">{{ $a->starts_at->format('H:i') }} – {{ $a->ends_at->format('H:i') }}</div>
                                </td>
                                <td class="px-6 py-3">
                                    <div class="font-medium text-gray-800">{{ $a->pet->name }}</div>
                                    @unless (auth()->user()->isClient())
                                        <div class="text-xs text-gray-500">{{ $a->pet->client->full_name }} · {{ $a->pet->client->phone }}</div>
                                    @endunless
                                </td>
                                <td class="px-6 py-3">{{ $a->service->name }}</td>
                                <td class="px-6 py-3">
                                    <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $a->veterinarian->color }}"></span>
                                    {{ $a->veterinarian->name }}
                                </td>
                                <td class="px-6 py-3"><x-status-badge :appointment="$a" /></td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('appointments.show', $a) }}" class="text-indigo-600 hover:underline">Ver</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">
                                <x-empty-state icon="calendar" title="No hay citas con estos filtros" message="Cambia la fecha o el estado, o reserva una nueva cita.">
                                    @can('create', App\Models\Appointment::class)
                                        <x-link-button :href="route('appointments.create')"><x-icon name="plus" class="h-4 w-4" /> Reservar cita</x-link-button>
                                    @endcan
                                </x-empty-state>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="mt-4">{{ $appointments->links() }}</div>
    </div>
</x-app-layout>
