<ul class="divide-y divide-gray-100">
    @forelse ($appointments as $a)
        <li>
            <a href="{{ route('appointments.show', $a) }}" class="flex flex-wrap items-center gap-3 px-6 py-3 text-sm hover:bg-gray-50">
                <span class="w-32 text-gray-600">{{ $a->starts_at->format('d/m/Y H:i') }}</span>
                <span class="flex-1 font-medium text-gray-800">
                    @if ($showPet ?? false) {{ $a->pet->name }} · @endif {{ $a->service->name }}
                    <span class="font-normal text-gray-500">— {{ $a->veterinarian->name }}</span>
                </span>
                <x-status-badge :appointment="$a" />
            </a>
        </li>
    @empty
        <li class="px-6 py-8 text-center text-gray-500">Sin citas registradas.</li>
    @endforelse
</ul>
