@props(['variant' => 'primary'])

@php
$classes = match ($variant) {
    'secondary' => 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700',
    'danger' => 'border-transparent bg-red-600 text-white hover:bg-red-500 focus:ring-red-500',
    default => 'border-transparent bg-indigo-600 text-white hover:bg-indigo-500 focus:ring-indigo-500',
};
@endphp

<a {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-1.5 rounded-lg border px-4 py-2 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-gray-900 $classes"]) }}>
    {{ $slot }}
</a>
