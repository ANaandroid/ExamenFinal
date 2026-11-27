@csrf

@php
    $initial = [
        'pet_id' => (string) old('pet_id', $appointment->pet_id ?? ''),
        'service_id' => (string) old('service_id', $appointment->service_id ?? ''),
        'veterinarian_id' => (string) old('veterinarian_id', $appointment->veterinarian_id ?? ''),
        'date' => old('date', $selectedDate),
        'time' => old('time', $appointment->starts_at?->format('H:i') ?? ''),
    ];
    $serviceInfo = $services->mapWithKeys(fn ($s) => [$s->id => ['price' => money($s->price), 'duration' => $s->duration_minutes]]);
@endphp

<div x-data="appointmentForm(@js($initial), @js(route('appointments.slots')), @js($appointment->id), @js($serviceInfo))" x-init="loadSlots()" class="space-y-5">
    <div>
        <x-input-label for="pet_id" value="Mascota *" />
        <x-select id="pet_id" name="pet_id" class="mt-1 block w-full" x-model="form.pet_id" required>
            <option value="">Selecciona la mascota…</option>
            @foreach ($pets as $pet)
                <option value="{{ $pet->id }}">
                    {{ $pet->name }} ({{ $pet->species->label() }}){{ auth()->user()->isStaff() ? ' — '.$pet->client->full_name : '' }}
                </option>
            @endforeach
        </x-select>
        @if ($pets->isEmpty())
            <p class="mt-1 text-sm text-amber-700">No hay mascotas registradas. <a href="{{ route('pets.create') }}" class="underline">Registra una primero</a>.</p>
        @endif
        <x-input-error :messages="$errors->get('pet_id')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <x-input-label for="service_id" value="Servicio *" />
            <x-select id="service_id" name="service_id" class="mt-1 block w-full" x-model="form.service_id" @change="loadSlots()" required>
                <option value="">Selecciona el servicio…</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                @endforeach
            </x-select>
            <p class="mt-1 text-xs text-gray-500" x-show="services[form.service_id]" x-cloak>
                <span x-text="services[form.service_id]?.price"></span> · <span x-text="services[form.service_id]?.duration"></span> min
            </p>
            <x-input-error :messages="$errors->get('service_id')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="veterinarian_id" value="Veterinario *" />
            <x-select id="veterinarian_id" name="veterinarian_id" class="mt-1 block w-full" x-model="form.veterinarian_id" @change="loadSlots()" required>
                <option value="">Selecciona el veterinario…</option>
                @foreach ($veterinarians as $vet)
                    <option value="{{ $vet->id }}">{{ $vet->name }}{{ $vet->specialty ? ' — '.$vet->specialty : '' }}</option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('veterinarian_id')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="date" value="Fecha *" />
        <x-text-input id="date" name="date" type="date" class="mt-1 block w-full sm:w-60" x-model="form.date" @change="loadSlots()" min="{{ today()->format('Y-m-d') }}" required />
        <x-input-error :messages="$errors->get('date')" class="mt-2" />
    </div>

    <div>
        <x-input-label value="Horario disponible *" />
        <input type="hidden" name="time" :value="form.time">

        <div class="mt-2 min-h-[3rem]">
            <p x-show="!ready" class="text-sm text-gray-500">Elige servicio, veterinario y fecha para ver los horarios libres.</p>
            <p x-show="ready && loading" x-cloak class="text-sm text-gray-500">Buscando horarios…</p>
            <p x-show="ready && !loading && slots.length === 0" x-cloak class="text-sm text-amber-700">
                No hay horarios disponibles ese día. Prueba con otra fecha u otro veterinario.
            </p>
            <div x-show="ready && !loading && slots.length" x-cloak class="grid grid-cols-4 sm:grid-cols-8 gap-2">
                <template x-for="slot in slots" :key="slot">
                    <button type="button" @click="form.time = slot" x-text="slot"
                            class="rounded-md border px-2 py-2 text-sm font-medium transition"
                            :class="form.time === slot ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-indigo-400'"></button>
                </template>
            </div>
        </div>
        <x-input-error :messages="$errors->get('time')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="reason" value="Motivo de la consulta" />
        <x-text-input id="reason" name="reason" class="mt-1 block w-full" :value="old('reason', $appointment->reason)" placeholder="Ej. vómitos desde ayer, control anual, vacuna…" />
        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="notes" value="Notas adicionales" />
        <x-textarea id="notes" name="notes" class="mt-1 block w-full" rows="2">{{ old('notes', $appointment->notes) }}</x-textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <x-link-button variant="secondary" :href="$appointment->exists ? route('appointments.show', $appointment) : route('appointments.index')">Cancelar</x-link-button>
        <x-primary-button x-bind:disabled="!form.time" class="disabled:opacity-50">
            {{ $appointment->exists ? 'Guardar cambios' : 'Reservar cita' }}
        </x-primary-button>
    </div>
</div>

@push('scripts')
<script>
    function appointmentForm(initial, slotsUrl, ignoreId, services) {
        return {
            form: initial,
            services,
            slots: [],
            loading: false,
            get ready() {
                return this.form.service_id && this.form.veterinarian_id && this.form.date;
            },
            async loadSlots() {
                if (!this.ready) { this.slots = []; return; }
                this.loading = true;
                const params = new URLSearchParams({
                    service_id: this.form.service_id,
                    veterinarian_id: this.form.veterinarian_id,
                    date: this.form.date,
                });
                if (ignoreId) params.append('ignore', ignoreId);
                try {
                    const res = await fetch(`${slotsUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    this.slots = res.ok ? (await res.json()).slots : [];
                } catch (e) {
                    this.slots = [];
                }
                if (!this.slots.includes(this.form.time)) this.form.time = '';
                this.loading = false;
            },
        };
    }
</script>
@endpush
