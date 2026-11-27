{{-- Alterna claro/oscuro; la preferencia se guarda en localStorage (ver resources/js/theme.js). --}}
<button type="button" x-data @click="window.vetcareTheme.toggle()"
        {{ $attributes->merge(['class' => 'inline-flex h-9 w-9 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200']) }}
        aria-label="Cambiar entre modo claro y oscuro" title="Modo claro / oscuro">
    <x-icon name="moon" class="h-5 w-5 dark:hidden" />
    <x-icon name="sun" class="hidden h-5 w-5 dark:block" />
</button>
