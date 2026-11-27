<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
    <title>{{ config('vetcare.clinic.name') }} · Clínica veterinaria</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-white text-gray-800 dark:bg-gray-950 dark:text-gray-100">
    <header class="sticky top-0 z-30 border-b border-gray-100 bg-white/90 backdrop-blur dark:border-gray-800 dark:bg-gray-950/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600">
                    <x-application-logo class="h-6 w-6 fill-current text-white" />
                </span>
                <span class="text-lg font-bold">VetCare</span>
            </a>
            <nav class="flex items-center gap-2 text-sm">
                <x-theme-toggle />
                @auth
                    <x-link-button :href="route('dashboard')">Ir a mi panel</x-link-button>
                @else
                    <a href="{{ route('login') }}" class="hidden px-3 font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white sm:block">Iniciar sesión</a>
                    @if (Route::has('register'))
                        <x-link-button :href="route('register')">Crear cuenta</x-link-button>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <section class="relative overflow-hidden bg-gradient-to-br from-brand-50 via-white to-accent-50 dark:from-brand-950/60 dark:via-gray-950 dark:to-emerald-950/40">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:px-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    <x-icon name="heart" class="h-4 w-4" /> {{ config('vetcare.clinic.name') }}
                </span>
                <h1 class="mt-5 text-4xl font-bold leading-tight sm:text-5xl">Cuidamos a quien te cuida.</h1>
                <p class="mt-5 text-lg text-gray-600 dark:text-gray-300">
                    Reserva citas en línea, revisa el historial clínico y el carnet de vacunas de tus mascotas,
                    y recibe recordatorios para que nunca se te pase una dosis.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-link-button :href="auth()->check() ? route('appointments.create') : route('register')" class="!px-6 !py-3">
                        <x-icon name="calendar" /> Reservar una cita
                    </x-link-button>
                    <x-link-button variant="secondary" href="#servicios" class="!px-6 !py-3">Ver servicios</x-link-button>
                </div>
            </div>
            <div class="relative">
                <img src="{{ asset('images/hero-pets.svg') }}" alt="Perro y gato atendidos en la clínica" class="mx-auto w-full max-w-lg drop-shadow-xl">
            </div>
        </div>
    </section>

    <section class="relative z-10 mx-auto -mt-10 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['calendar', 'Citas en línea', 'Elige el servicio, el veterinario y el horario disponible.'],
                    ['clipboard', 'Historia clínica', 'Consultas, diagnósticos y tratamientos en un solo lugar.'],
                    ['check-circle', 'Carnet de vacunas', 'Controla vacunas y desparasitaciones con alertas.'],
                    ['chart', 'Seguimiento', 'Curva de peso y recetas en PDF de cada consulta.'],
                ] as [$icon, $title, $text])
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 dark:bg-gray-900 dark:ring-gray-800">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300"><x-icon :name="$icon" /></span>
                        <p class="mt-3 font-semibold">{{ $title }}</p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
    </section>

    <section id="servicios" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold">Nuestros servicios</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($services as $service)
                <div class="rounded-2xl border border-gray-100 p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-semibold">{{ $service->name }}</h3>
                        <span class="whitespace-nowrap font-semibold text-emerald-600 dark:text-emerald-400">{{ money($service->price) }}</span>
                    </div>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ $service->description }}</p>
                    <p class="mt-3 flex items-center gap-1 text-xs text-gray-400"><x-icon name="clock" class="h-4 w-4" /> {{ $service->duration_minutes }} min aprox.</p>
                </div>
            @empty
                <p class="text-gray-500">Pronto publicaremos nuestros servicios.</p>
            @endforelse
        </div>
    </section>

    <footer class="border-t border-gray-100 py-8 text-center text-sm text-gray-500 dark:border-gray-800">
        © {{ date('Y') }} {{ config('vetcare.clinic.name') }} · {{ config('vetcare.clinic.address') }} · Tel. {{ config('vetcare.clinic.phone') }}
    </footer>
</body>
</html>
