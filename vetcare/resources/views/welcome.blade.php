<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VetCare · Clínica veterinaria</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-gray-800 bg-white">
    <header class="border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <x-application-logo class="h-8 w-auto fill-current text-indigo-600" />
                <span class="font-bold text-lg">VetCare</span>
            </a>
            <nav class="flex items-center gap-3 text-sm">
                @auth
                    <x-link-button :href="route('dashboard')">Ir a mi panel</x-link-button>
                @else
                    <a href="{{ route('login') }}" class="font-medium text-gray-600 hover:text-gray-900">Iniciar sesión</a>
                    @if (Route::has('register'))
                        <x-link-button :href="route('register')">Crear cuenta</x-link-button>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <section class="bg-gradient-to-br from-indigo-50 via-white to-emerald-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <h1 class="text-4xl sm:text-5xl font-bold leading-tight">Cuidamos a quien te cuida.</h1>
                <p class="mt-5 text-lg text-gray-600">
                    Reserva citas en línea, revisa el historial clínico y el carnet de vacunas de tus mascotas,
                    y recibe recordatorios para que nunca se te pase una dosis.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-link-button :href="auth()->check() ? route('appointments.create') : route('register')" class="!text-sm !px-6 !py-3">
                        Reservar una cita
                    </x-link-button>
                    <x-link-button variant="secondary" href="#servicios" class="!text-sm !px-6 !py-3">Ver servicios</x-link-button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                @foreach ([
                    ['Citas en línea', 'Elige el servicio, el veterinario y el horario disponible.'],
                    ['Historia clínica', 'Todas las consultas, diagnósticos y tratamientos en un solo lugar.'],
                    ['Carnet de vacunas', 'Controla vacunas y desparasitaciones con alertas.'],
                    ['Recetas digitales', 'Descarga las indicaciones del veterinario en PDF.'],
                ] as [$title, $text])
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
                        <p class="font-semibold text-indigo-700">{{ $title }}</p>
                        <p class="mt-1 text-sm text-gray-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="servicios" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h2 class="text-2xl font-bold">Nuestros servicios</h2>
        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($services as $service)
                <div class="rounded-lg border border-gray-100 p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-semibold">{{ $service->name }}</h3>
                        <span class="whitespace-nowrap font-semibold text-emerald-600">{{ money($service->price) }}</span>
                    </div>
                    <p class="mt-2 text-sm text-gray-600">{{ $service->description }}</p>
                    <p class="mt-3 text-xs text-gray-400">Duración aprox.: {{ $service->duration_minutes }} min</p>
                </div>
            @empty
                <p class="text-gray-500">Pronto publicaremos nuestros servicios.</p>
            @endforelse
        </div>
    </section>

    <footer class="border-t border-gray-100 py-8 text-center text-sm text-gray-500">
        © {{ date('Y') }} VetCare — Sistema de gestión veterinaria
    </footer>
</body>
</html>
