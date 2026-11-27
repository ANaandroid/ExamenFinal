@foreach ($section->textFields() as $field => $label)
    <div>
        <x-input-label :for="$field" :value="$label" />
        <x-textarea :id="$field" :name="$field" class="mt-1 block w-full">{{ old($field, $record->{$field}) }}</x-textarea>
        <x-input-error :messages="$errors->get($field)" class="mt-2" />
    </div>
@endforeach
