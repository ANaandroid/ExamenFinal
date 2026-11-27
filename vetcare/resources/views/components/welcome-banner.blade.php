@props(['title', 'subtitle' => null])

{{-- Bienvenida con ilustración (paneles del personal y del cliente). --}}
<section {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-700 via-brand-600 to-brand-500 p-6 text-white shadow-sm sm:p-8']) }}>
    <div class="relative z-10 max-w-xl">
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-2 text-brand-50/90">{{ $subtitle }}</p>
        @endif
        @if ($slot->isNotEmpty())
            <div class="mt-5 flex flex-wrap gap-2">{{ $slot }}</div>
        @endif
    </div>
    <img src="{{ asset('images/hero-pets.svg') }}" alt="" aria-hidden="true"
         class="pointer-events-none absolute -bottom-6 end-2 hidden h-52 w-auto drop-shadow-xl md:block lg:h-60">
    <svg class="pointer-events-none absolute -end-10 -top-10 h-48 w-48 text-white/10" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
        <ellipse cx="18" cy="22" rx="6" ry="8"/><ellipse cx="46" cy="22" rx="6" ry="8"/><ellipse cx="8" cy="36" rx="5" ry="7"/><ellipse cx="56" cy="36" rx="5" ry="7"/>
        <path d="M32 30c-9 0-17 12-17 20 0 5 4 8 9 8 3 0 5-2 8-2s5 2 8 2c5 0 9-3 9-8 0-8-8-20-17-20z"/>
    </svg>
</section>
