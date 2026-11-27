@csrf

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div class="sm:col-span-2">
        <x-input-label for="reason" value="Motivo de consulta *" />
        <x-text-input id="reason" name="reason" class="mt-1 block w-full" :value="old('reason', $record->reason)" required autofocus />
        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
    </div>
    @foreach (['symptoms' => 'Síntomas', 'diagnosis' => 'Diagnóstico', 'treatment' => 'Tratamiento'] as $field => $label)
        <div class="sm:col-span-2">
            <x-input-label :for="$field" :value="$label" />
            <x-textarea :id="$field" :name="$field" class="mt-1 block w-full">{{ old($field, $record->{$field}) }}</x-textarea>
            <x-input-error :messages="$errors->get($field)" class="mt-2" />
        </div>
    @endforeach
    <div>
        <x-input-label for="weight" value="Peso (kg)" />
        <x-text-input id="weight" name="weight" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('weight', $record->weight)" />
        <x-input-error :messages="$errors->get('weight')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="temperature" value="Temperatura (°C)" />
        <x-text-input id="temperature" name="temperature" type="number" step="0.1" class="mt-1 block w-full" :value="old('temperature', $record->temperature)" />
        <x-input-error :messages="$errors->get('temperature')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="heart_rate" value="Frecuencia cardiaca (lpm)" />
        <x-text-input id="heart_rate" name="heart_rate" type="number" class="mt-1 block w-full" :value="old('heart_rate', $record->heart_rate)" />
        <x-input-error :messages="$errors->get('heart_rate')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="next_visit_date" value="Próxima visita" />
        <x-text-input id="next_visit_date" name="next_visit_date" type="date" class="mt-1 block w-full" :value="old('next_visit_date', $record->next_visit_date?->toDateString())" />
        <x-input-error :messages="$errors->get('next_visit_date')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="observations" value="Observaciones" />
        <x-textarea id="observations" name="observations" class="mt-1 block w-full">{{ old('observations', $record->observations) }}</x-textarea>
        <x-input-error :messages="$errors->get('observations')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <x-link-button variant="secondary" :href="url()->previous()">Cancelar</x-link-button>
    <x-primary-button>{{ $submitLabel }}</x-primary-button>
</div>
