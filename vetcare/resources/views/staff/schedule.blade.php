@use('App\Models\Schedule')

@php
    $blocks = old('blocks', $member->veterinarian->schedules
        ->map(fn ($s) => ['day_of_week' => $s->day_of_week, 'start_time' => substr($s->start_time, 0, 5), 'end_time' => substr($s->end_time, 0, 5)])
        ->all());
@endphp

<x-app-layout>
    <x-slot name="title">Horario de {{ $member->name }}</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Horario de atención: {{ $member->name }}</h2>
            <p class="text-sm text-gray-500">Puedes agregar varios bloques por día (ej. 09:00–13:00 y 15:00–19:00). Las citas ya reservadas no cambian.</p>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" action="{{ route('staff.schedule.update', $member) }}"
                  x-data="{ blocks: @js(array_values($blocks)), max: {{ App\Http\Requests\ScheduleRequest::MAX_BLOCKS }} }">
                @csrf
                @method('PUT')

                <x-input-error :messages="$errors->get('blocks')" class="mb-4" />
                @foreach ($errors->get('blocks.*') as $messages)
                    <x-input-error :messages="$messages" class="mb-2" />
                @endforeach

                <template x-for="(block, index) in blocks" :key="index">
                    <div class="mb-3 flex flex-wrap items-end gap-3">
                        <div>
                            <label class="text-xs text-gray-500">Día</label>
                            <select :name="`blocks[${index}][day_of_week]`" x-model="block.day_of_week" class="mt-1 block rounded-md border-gray-300 text-sm shadow-sm">
                                @foreach (Schedule::DAYS as $number => $day)
                                    <option value="{{ $number }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Desde</label>
                            <input type="time" :name="`blocks[${index}][start_time]`" x-model="block.start_time" class="mt-1 block rounded-md border-gray-300 text-sm shadow-sm" required>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Hasta</label>
                            <input type="time" :name="`blocks[${index}][end_time]`" x-model="block.end_time" class="mt-1 block rounded-md border-gray-300 text-sm shadow-sm" required>
                        </div>
                        <button type="button" class="pb-2 text-sm text-red-600 hover:underline" @click="blocks.splice(index, 1)">Quitar</button>
                    </div>
                </template>

                <p x-show="blocks.length === 0" class="text-sm text-gray-500">Sin bloques: el veterinario no aparecerá con horarios disponibles.</p>

                <div class="mt-4 flex justify-between gap-2">
                    <x-secondary-button type="button" x-show="blocks.length < max" @click="blocks.push({ day_of_week: '1', start_time: '09:00', end_time: '13:00' })">+ Bloque</x-secondary-button>
                    <div class="flex gap-2">
                        <x-link-button variant="secondary" :href="route('staff.index')">Cancelar</x-link-button>
                        <x-primary-button>Guardar horario</x-primary-button>
                    </div>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
