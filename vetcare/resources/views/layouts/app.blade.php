@php
    use App\Support\Navigation;

    $user = Auth::user();
    $sections = Navigation::sections($user);
    $breadcrumbs = Navigation::breadcrumbs($user, isset($title) ? (string) $title : null);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'VetCare') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900 dark:bg-gray-950 dark:text-gray-100"
          x-data="{ drawer: false, collapsed: false }"
          x-init="try { collapsed = localStorage.getItem('vetcare-sidebar') === 'collapsed' } catch (e) {}
                  $watch('collapsed', v => { try { localStorage.setItem('vetcare-sidebar', v ? 'collapsed' : 'expanded') } catch (e) {} })"
          @keydown.escape.window="drawer = false">

        {{-- Fondo oscuro del cajón en el celular --}}
        <div x-show="drawer" x-cloak x-transition.opacity @click="drawer = false" class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

        @include('layouts.sidebar')

        <div class="flex min-h-screen flex-col transition-[padding] duration-200" :class="collapsed ? 'lg:ps-20' : 'lg:ps-64'">
            {{-- Barra superior --}}
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur dark:border-gray-800 dark:bg-gray-900/90 sm:px-6">
                <button type="button" class="rounded-md p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 lg:hidden" @click="drawer = true" aria-label="Abrir menú">
                    <x-icon name="bars" class="h-6 w-6" />
                </button>
                <button type="button" class="hidden rounded-md p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 lg:inline-flex" @click="collapsed = ! collapsed" aria-label="Contraer o expandir el menú">
                    <x-icon name="chevron-double-left" class="h-5 w-5 transition-transform" ::class="collapsed && 'rotate-180'" />
                </button>

                <x-breadcrumbs :items="$breadcrumbs" class="hidden flex-1 sm:flex" />
                <div class="flex-1 sm:hidden"></div>

                <x-theme-toggle />

                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button type="button" class="flex items-center gap-2 rounded-md p-1.5 text-start hover:bg-gray-100 dark:hover:bg-gray-800">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden text-sm leading-tight md:block">
                                <span class="block font-medium text-gray-800 dark:text-gray-100">{{ $user->name }}</span>
                                <span class="block text-xs text-indigo-600 dark:text-indigo-400">{{ $user->role()?->label() }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-gray-400 md:block" />
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <div class="border-b border-gray-100 px-4 py-2 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">{{ $user->email }}</div>
                        <x-dropdown-link :href="route('profile.edit')"><x-icon name="user-circle" class="me-2 inline h-4 w-4" />Mi perfil</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                <x-icon name="logout" class="me-2 inline h-4 w-4" />Cerrar sesión
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </header>

            <main class="flex-1 py-6">
                @isset($header)
                    <div class="mx-auto mb-6 flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                @endisset

                {{ $slot }}
            </main>

            <footer class="px-4 py-4 text-center text-xs text-gray-400 dark:text-gray-600">{{ config('vetcare.clinic.name') }}</footer>
        </div>

        <x-toasts />
        @stack('scripts')
    </body>
</html>
