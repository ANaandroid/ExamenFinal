<x-app-layout>
    <x-slot name="title">Sala de espera</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Sala de espera</h2>
            <p class="text-sm text-gray-500">{{ ucfirst(today()->translatedFormat('l d \d\e F')) }} · se actualiza cada {{ config('vetcare.waiting_room.refresh_seconds') }} s</p>
        </div>
        <form method="GET">
            <x-select name="veterinarian_id" onchange="this.form.submit()">
                <option value="0">Todos los veterinarios</option>
                @foreach ($veterinarians as $vet)
                    <option value="{{ $vet->id }}" @selected($vetFilter === $vet->id)>{{ $vet->name }}</option>
                @endforeach
            </x-select>
        </form>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-input-error :messages="$errors->get('appointment')" class="mb-4" />
        <div id="waiting-room-board"
             x-data="{ async refresh() {
                 const response = await fetch(@js(route('waiting-room.board', ['veterinarian_id' => $vetFilter])), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                 if (response.ok) { $el.innerHTML = await response.text(); }
             } }"
             x-init="setInterval(() => refresh(), {{ config('vetcare.waiting_room.refresh_seconds') * 1000 }})">
            @include('waiting-room._board')
        </div>
    </div>
</x-app-layout>
