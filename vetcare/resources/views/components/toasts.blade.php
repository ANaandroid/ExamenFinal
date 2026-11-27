{{-- Avisos flotantes: mensajes de la sesión y errores de validación. --}}
@php
    $toasts = collect([
        session('success') ? ['type' => 'success', 'message' => session('success')] : null,
        session('error') ? ['type' => 'error', 'message' => session('error')] : null,
        session('status') && is_string(session('status')) && ! str_contains(session('status'), '-') ? ['type' => 'success', 'message' => session('status')] : null,
        $errors->any() ? ['type' => 'error', 'message' => $errors->count() === 1 ? $errors->first() : 'Revisa los datos marcados en el formulario ('.$errors->count().' errores).'] : null,
    ])->filter()->values();
@endphp

<div aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-0 z-[60] flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6">
    @foreach ($toasts as $toast)
        <div x-data="{ show: false }"
             x-init="$nextTick(() => show = true); setTimeout(() => show = false, {{ $toast['type'] === 'error' ? 9000 : 5000 }})"
             x-show="show" x-cloak
             x-transition:enter="transform ease-out duration-300" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             role="{{ $toast['type'] === 'error' ? 'alert' : 'status' }}"
             data-toast="{{ $toast['type'] }}"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg bg-white p-4 text-sm shadow-lg ring-1 ring-black/5 dark:bg-gray-800 dark:ring-white/10">
            <x-icon :name="$toast['type'] === 'error' ? 'exclamation-circle' : 'check-circle'"
                    @class(['h-6 w-6', 'text-red-500' => $toast['type'] === 'error', 'text-emerald-500' => $toast['type'] !== 'error']) />
            <p class="flex-1 text-gray-700 dark:text-gray-200">{{ $toast['message'] }}</p>
            <button type="button" @click="show = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                <x-icon name="x-mark" class="h-4 w-4" />
            </button>
        </div>
    @endforeach
</div>
