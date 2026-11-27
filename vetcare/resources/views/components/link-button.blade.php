@props(['variant' => 'primary'])

@php
$classes = match ($variant) {
    'secondary' => 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700',
    'danger' => 'border-transparent bg-red-600 text-white hover:bg-red-500 focus:ring-red-500',
    // Sobre fondos de color (banners): blanco también en modo oscuro.
    'inverse' => 'border-transparent bg-white text-brand-700 hover:bg-brand-50 focus:ring-white dark:bg-white dark:text-brand-700 dark:hover:bg-brand-50',
    'ghost' => 'border-white/40 bg-white/10 text-white hover:bg-white/20 focus:ring-white',
    default => 'border-transparent bg-brand-600 text-white hover:bg-brand-500 focus:ring-brand-500',
};
@endphp

<a {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-1.5 rounded-lg border px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-gray-900 $classes"]) }}>
    {{ $slot }}
</a>
