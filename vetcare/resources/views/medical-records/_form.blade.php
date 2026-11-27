@csrf

@use('App\Enums\SoapSection')

<div class="space-y-6">
    {{-- S: Subjetivo --}}
    <fieldset class="rounded-md border border-gray-200 p-4">
        <legend class="px-1 text-sm font-semibold text-indigo-700">S · {{ SoapSection::Subjective->label() }} <span class="font-normal text-gray-500">— {{ SoapSection::Subjective->hint() }}</span></legend>
        <div class="space-y-4">
            <div>
                <x-input-label for="reason" value="Motivo de consulta *" />
                <x-text-input id="reason" name="reason" class="mt-1 block w-full" :value="old('reason', $record->reason)" required autofocus />
                <x-input-error :messages="$errors->get('reason')" class="mt-2" />
            </div>
            @include('medical-records._text-fields', ['section' => SoapSection::Subjective])
        </div>
    </fieldset>

    {{-- O: Objetivo --}}
    <fieldset class="rounded-md border border-gray-200 p-4">
        <legend class="px-1 text-sm font-semibold text-indigo-700">O · {{ SoapSection::Objective->label() }} <span class="font-normal text-gray-500">— {{ SoapSection::Objective->hint() }}</span></legend>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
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
        </div>
        <div class="mt-4 space-y-4">
            @include('medical-records._text-fields', ['section' => SoapSection::Objective])
        </div>
    </fieldset>

    {{-- A: Evaluación --}}
    <fieldset class="rounded-md border border-gray-200 p-4">
        <legend class="px-1 text-sm font-semibold text-indigo-700">A · {{ SoapSection::Assessment->label() }} <span class="font-normal text-gray-500">— {{ SoapSection::Assessment->hint() }}</span></legend>
        <div class="space-y-4">
            @include('medical-records._text-fields', ['section' => SoapSection::Assessment])
        </div>
    </fieldset>

    {{-- P: Plan --}}
    <fieldset class="rounded-md border border-gray-200 p-4">
        <legend class="px-1 text-sm font-semibold text-indigo-700">P · {{ SoapSection::Plan->label() }} <span class="font-normal text-gray-500">— {{ SoapSection::Plan->hint() }}</span></legend>
        <div class="space-y-4">
            @include('medical-records._text-fields', ['section' => SoapSection::Plan])
            <div class="sm:w-1/2">
                <x-input-label for="next_visit_date" value="Próxima visita" />
                <x-text-input id="next_visit_date" name="next_visit_date" type="date" class="mt-1 block w-full" :value="old('next_visit_date', $record->next_visit_date?->toDateString())" />
                <x-input-error :messages="$errors->get('next_visit_date')" class="mt-2" />
            </div>
        </div>
@php
    $emptyItem = ['medication' => '', 'dose' => '', 'frequency' => '', 'duration' => '', 'notes' => ''];
    $items = old('items', $record->prescription?->items->map->only(array_keys($emptyItem))->all() ?? []);
@endphp

<div class="mt-6 border-t border-gray-100 pt-4"
     x-data="{ items: @js(array_values($items)), max: {{ App\Http\Requests\MedicalRecordRequest::MAX_PRESCRIPTION_ITEMS }}, empty: @js($emptyItem) }">
    <div class="flex items-center justify-between">
        <h3 class="font-semibold text-gray-800">Receta <span class="text-sm font-normal text-gray-500">(opcional)</span></h3>
        <x-secondary-button type="button" @click="items.push({ ...empty })" x-show="items.length < max">+ Medicamento</x-secondary-button>
    </div>
    <x-input-error :messages="$errors->get('items')" class="mt-2" />

    <template x-for="(item, index) in items" :key="index">
        <div class="mt-4 grid grid-cols-1 gap-3 rounded-md border border-gray-200 p-4 sm:grid-cols-6">
            <div class="sm:col-span-2">
                <label class="text-xs text-gray-500">Medicamento *</label>
                <input type="text" :name="`items[${index}][medication]`" x-model="item.medication" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm" required>
            </div>
            <div>
                <label class="text-xs text-gray-500">Dosis *</label>
                <input type="text" :name="`items[${index}][dose]`" x-model="item.dose" placeholder="1 tableta" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm" required>
            </div>
            <div>
                <label class="text-xs text-gray-500">Frecuencia *</label>
                <input type="text" :name="`items[${index}][frequency]`" x-model="item.frequency" placeholder="cada 12 h" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm" required>
            </div>
            <div>
                <label class="text-xs text-gray-500">Duración *</label>
                <input type="text" :name="`items[${index}][duration]`" x-model="item.duration" placeholder="7 días" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm" required>
            </div>
            <div class="flex items-end">
                <button type="button" class="text-sm text-red-600 hover:underline" @click="items.splice(index, 1)">Quitar</button>
            </div>
            <div class="sm:col-span-6">
                <input type="text" :name="`items[${index}][notes]`" x-model="item.notes" placeholder="Notas (ej. dar con comida)" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
            </div>
        </div>
    </template>
    @foreach ($errors->get('items.*') as $messages)
        <x-input-error :messages="$messages" class="mt-2" />
    @endforeach

    <div class="mt-4">
        <x-input-label for="prescription_instructions" value="Indicaciones generales" />
        <x-textarea id="prescription_instructions" name="prescription_instructions" class="mt-1 block w-full">{{ old('prescription_instructions', $record->prescription?->instructions) }}</x-textarea>
        <x-input-error :messages="$errors->get('prescription_instructions')" class="mt-2" />
    </div>
</div>

    </fieldset>

    <fieldset class="rounded-md border border-gray-200 p-4">
        <legend class="px-1 text-sm font-semibold text-indigo-700">Adjuntos <span class="font-normal text-gray-500">— radiografías, análisis, fotos</span></legend>
        <input type="file" name="attachments[]" multiple accept=".{{ implode(',.', config('vetcare.attachments.mimes')) }}"
               class="block w-full text-sm text-gray-600 file:me-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
        <p class="mt-1 text-xs text-gray-500">
            {{ strtoupper(implode(', ', config('vetcare.attachments.mimes'))) }} · máximo {{ Illuminate\Support\Number::fileSize(config('vetcare.attachments.max_kb') * 1024) }} por archivo.
            @if ($record->exists) Los archivos ya adjuntos se gestionan desde el detalle de la consulta. @endif
        </p>
        <x-input-error :messages="$errors->get('attachments')" class="mt-2" />
        @foreach ($errors->get('attachments.*') as $messages)
            <x-input-error :messages="$messages" class="mt-2" />
        @endforeach
    </fieldset>
</div>

<div class="mt-6 flex justify-end gap-2">
    <x-link-button variant="secondary" :href="url()->previous()">Cancelar</x-link-button>
    <x-primary-button>{{ $submitLabel }}</x-primary-button>
</div>
