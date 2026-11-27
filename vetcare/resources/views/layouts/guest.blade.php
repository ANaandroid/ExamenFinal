<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'VetCare') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 dark:text-gray-100">
        <div class="grid min-h-screen lg:grid-cols-2">
            {{-- Panel de marca --}}
            <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-800 via-brand-700 to-brand-500 p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/30">
                        <x-application-logo class="h-7 w-7 fill-current text-white" />
                    </span>
                    <span class="text-2xl font-bold">VetCare</span>
                </a>
                <div>
                    <img src="{{ asset('images/hero-pets.svg') }}" alt="" aria-hidden="true" class="mb-6 w-80 max-w-full drop-shadow-2xl">
                    <h1 class="text-4xl font-bold leading-tight">Cuidamos a quien te cuida.</h1>
                    <ul class="mt-8 space-y-3 text-brand-50">
                        @foreach (['Citas en línea con horarios disponibles', 'Historia clínica y carnet de vacunas', 'Recordatorios por correo y WhatsApp'] as $feature)
                            <li class="flex items-center gap-3"><x-icon name="check-circle" class="h-6 w-6 text-emerald-200" />{{ $feature }}</li>
                        @endforeach
                    </ul>
                </div>
                <p class="text-sm text-brand-100">{{ config('vetcare.clinic.name') }} · Tel. {{ config('vetcare.clinic.phone') }}</p>
                <x-application-logo class="pointer-events-none absolute -end-16 -top-16 h-72 w-72 fill-current text-white/10" />
            </aside>

            {{-- Formulario --}}
            <main class="relative flex flex-col items-center justify-center bg-gray-50 px-4 py-12 dark:bg-gray-950 sm:px-6">
                <x-theme-toggle class="absolute end-4 top-4" />
                <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2 lg:hidden">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600">
                        <x-application-logo class="h-6 w-6 fill-current text-white" />
                    </span>
                    <span class="text-xl font-bold">VetCare</span>
                </a>
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800 sm:p-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
        <x-toasts />
    </body>
</html>
