@use('App\Enums\WaitingRoomColumn')

<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
    @foreach (WaitingRoomColumn::cases() as $column)
        @php($items = $columns[$column->value])
        <section class="rounded-lg bg-gray-50 p-3">
            <h3 class="mb-3 flex items-center justify-between text-sm font-semibold text-gray-700">
                {{ $column->label() }}
                <span class="rounded-full bg-white px-2 py-0.5 text-xs text-gray-500 shadow-sm">{{ $items->count() }}</span>
            </h3>
            <div class="space-y-3">
                @forelse ($items as $appointment)
                    <article class="rounded-md border-s-4 {{ $column->accentClasses() }} bg-white p-3 text-sm shadow-sm">
                        <div class="flex justify-between gap-2">
                            <a href="{{ route('appointments.show', $appointment) }}" class="font-semibold text-gray-800 hover:text-indigo-600">
                                {{ $appointment->pet->species->emoji() }} {{ $appointment->pet->name }}
                            </a>
                            <span class="text-gray-500">{{ $appointment->starts_at->format('H:i') }}</span>
                        </div>
                        <p class="text-xs text-gray-500">{{ $appointment->pet->client->full_name }} · {{ $appointment->service->name }}</p>
                        <p class="text-xs text-gray-500">{{ $appointment->veterinarian->name }}</p>

                        @if ($column === WaitingRoomColumn::Waiting)
                            <p @class(['mt-2 text-xs font-medium', 'text-red-600' => $appointment->waitingMinutes() >= config('vetcare.waiting_room.long_wait_minutes'), 'text-amber-600' => $appointment->waitingMinutes() < config('vetcare.waiting_room.long_wait_minutes')])>
                                Esperando {{ $appointment->waitingMinutes() }} min
                            </p>
                        @elseif ($column === WaitingRoomColumn::InConsultation)
                            <p class="mt-2 text-xs text-indigo-600">En consulta desde las {{ $appointment->consultation_started_at->format('H:i') }} (esperó {{ $appointment->waitingMinutes() }} min)</p>
                        @endif

                        <div class="mt-2 flex flex-wrap gap-2">
                            @can('checkIn', $appointment)
                                <form method="POST" action="{{ route('waiting-room.check-in', $appointment) }}">
                                    @csrf
                                    <x-secondary-button type="submit" class="!px-2 !py-1">Llegó</x-secondary-button>
                                </form>
                            @endcan
                            @can('startConsultation', $appointment)
                                <form method="POST" action="{{ route('waiting-room.start', $appointment) }}">
                                    @csrf
                                    <x-primary-button class="!px-2 !py-1">Iniciar consulta</x-primary-button>
                                </form>
                            @endcan
                            @if ($column === WaitingRoomColumn::InConsultation)
                                @can('create', [App\Models\MedicalRecord::class, $appointment])
                                    <a href="{{ route('medical-records.create', $appointment) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Registrar consulta</a>
                                @endcan
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="py-6 text-center text-xs text-gray-400">Sin pacientes</p>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
