<x-app-layout>
    <x-slot name="title">{{ $pet->name }}</x-slot>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            @if ($pet->photo_url)
                <img src="{{ $pet->photo_url }}" alt="{{ $pet->name }}" class="h-16 w-16 rounded-full object-cover">
            @endif
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $pet->name }}
                    @if ($pet->deceased) <span class="text-sm font-normal text-gray-400">(fallecido)</span> @endif
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $pet->species->label() }}{{ $pet->breed ? ' · '.$pet->breed : '' }} · {{ $pet->sex->label() }}
                    @if ($pet->age) · {{ $pet->age }} @endif
                </p>
            </div>
        </div>
        <div class="flex gap-2">
            <x-link-button variant="secondary" :href="route('pets.qr', $pet)">Imprimir QR</x-link-button>
            @can('update', $pet)
                <x-link-button variant="secondary" :href="route('pets.edit', $pet)">Editar</x-link-button>
            @endcan
            @unless ($pet->deceased)
                <x-link-button :href="route('appointments.create', ['pet_id' => $pet->id])">Reservar cita</x-link-button>
            @endunless
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <x-card title="Ficha">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div><dt class="text-gray-500">Peso</dt><dd class="font-medium">{{ $pet->weight ? $pet->weight.' kg' : '—' }}</dd></div>
                    <div><dt class="text-gray-500">Color</dt><dd class="font-medium">{{ $pet->color ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Nacimiento</dt><dd class="font-medium">{{ $pet->birth_date?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Esterilizado</dt><dd class="font-medium">{{ $pet->sterilized ? 'Sí' : 'No' }}</dd></div>
                    <div class="col-span-2">
                        <dt class="text-gray-500">Alergias</dt>
                        <dd class="font-medium {{ $pet->allergies ? 'text-red-600' : '' }}">{{ $pet->allergies ?: 'Ninguna conocida' }}</dd>
                    </div>
                    @if ($pet->notes)
                        <div class="col-span-2"><dt class="text-gray-500">Observaciones</dt><dd>{{ $pet->notes }}</dd></div>
                    @endif
                </dl>
            </x-card>

            <x-card title="Dueño">
                <p class="font-medium">
                    @if (auth()->user()->isStaff())
                        <a href="{{ route('clients.show', $pet->client) }}" class="text-indigo-600 hover:underline">{{ $pet->client->full_name }}</a>
                    @else
                        {{ $pet->client->full_name }}
                    @endif
                </p>
                <p class="text-sm text-gray-500">{{ $pet->client->phone }} · {{ $pet->client->email }}</p>
            </x-card>
        </div>

        <div class="lg:col-span-2 space-y-6">
            @php($weightHistory = $pet->weightHistory())
            <x-card title="Curva de peso">
                @if ($weightHistory->count() >= 2)
                    <div class="h-56">
                        <canvas id="weight-chart" data-points="{{ $weightHistory->toJson() }}" aria-label="Curva de peso de {{ $pet->name }}"></canvas>
                    </div>
                    @vite('resources/js/weight-chart.js')
                @else
                    <p class="text-sm text-gray-500">La curva aparece cuando haya al menos dos consultas con peso registrado.</p>
                @endif
            </x-card>

            <x-card title="Carnet de vacunación" :padding="false">
                @can('create', [App\Models\Vaccination::class, $pet])
                    <x-slot name="actions">
                        <x-link-button variant="secondary" :href="route('vaccinations.create', $pet)">+ Registrar dosis</x-link-button>
                    </x-slot>
                @endcan
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Vacuna / tratamiento</th>
                                <th class="px-6 py-3">Aplicada</th>
                                <th class="px-6 py-3">Próxima dosis</th>
                                <th class="px-6 py-3">Veterinario</th>
                                <th class="px-6 py-3"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($pet->vaccinations as $v)
                                <tr>
                                    <td class="px-6 py-3">
                                        <span class="font-medium">{{ $v->name }}</span>
                                        <span class="ms-1 text-xs text-gray-400">{{ $v->type->label() }}</span>
                                    </td>
                                    <td class="px-6 py-3">{{ $v->applied_at->format('d/m/Y') }}</td>
                                    <td class="px-6 py-3">
                                        @if ($v->isSuperseded())
                                            <span class="text-gray-400">Cumplida</span>
                                        @elseif ($v->next_dose_at)
                                            <span @class(['font-medium', 'text-red-600' => $v->isOverdue(), 'text-amber-600' => $v->isDueWithin(config('vetcare.vaccine_alert_days.staff'))])>
                                                {{ $v->next_dose_at->format('d/m/Y') }}
                                            </span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-gray-600">{{ $v->veterinarian?->name ?? '—' }}</td>
                                    <td class="px-6 py-3 text-right">
                                        @can('update', $v)
                                            <a href="{{ route('vaccinations.edit', $v) }}" class="text-indigo-600 hover:underline">Editar</a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">Sin vacunas registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card title="Historia clínica" :padding="false">
                <ul class="divide-y divide-gray-100">
                    @forelse ($pet->medicalRecords as $record)
                        <li class="px-6 py-4">
                            <div class="flex justify-between text-sm">
                                <a href="{{ route('medical-records.show', $record) }}" class="font-semibold text-indigo-600 hover:underline">{{ $record->reason }}</a>
                                <span class="text-gray-500">{{ $record->visit_date->format('d/m/Y') }} · {{ $record->veterinarian->name }}</span>
                            </div>
                            @if ($record->diagnosis)
                                <p class="mt-1 text-sm text-gray-600"><span class="font-medium">Diagnóstico:</span> {{ $record->diagnosis }}</p>
                            @endif
                            @if ($record->treatment)
                                <p class="text-sm text-gray-600"><span class="font-medium">Tratamiento:</span> {{ $record->treatment }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-gray-500">Aún no hay consultas registradas.</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card title="Citas" :padding="false">
                @include('appointments._mini-list', ['appointments' => $appointments, 'showPet' => false])
            </x-card>
        </div>
    </div>
</x-app-layout>
