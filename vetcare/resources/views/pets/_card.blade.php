@php
    $emoji = ['perro' => '🐶', 'gato' => '🐱', 'ave' => '🐦', 'conejo' => '🐰', 'roedor' => '🐹', 'reptil' => '🦎'][$pet->species] ?? '🐾';
@endphp

<a href="{{ route('pets.show', $pet) }}" class="flex items-center gap-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-100 hover:ring-indigo-300 transition">
    @if ($pet->photo_url)
        <img src="{{ $pet->photo_url }}" alt="{{ $pet->name }}" class="h-14 w-14 rounded-full object-cover">
    @else
        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-2xl">{{ $emoji }}</div>
    @endif
    <div class="min-w-0">
        <p class="font-semibold text-gray-800 truncate">
            {{ $pet->name }}
            @if ($pet->deceased) <span class="text-xs font-normal text-gray-400">(fallecido)</span> @endif
        </p>
        <p class="text-sm text-gray-500 truncate">{{ $pet->species_label }}{{ $pet->breed ? ' · '.$pet->breed : '' }}</p>
        @if ($pet->age)
            <p class="text-xs text-gray-400">{{ $pet->age }}</p>
        @endif
    </div>
</a>
