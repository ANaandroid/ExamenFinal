@props(['variant' => 'primary'])

@php
$classes = match ($variant) {
    'secondary' => 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50 focus:ring-indigo-500',
    'danger' => 'bg-red-600 border-transparent text-white hover:bg-red-500 focus:ring-red-500',
    default => 'bg-indigo-600 border-transparent text-white hover:bg-indigo-500 focus:ring-indigo-500',
};
@endphp

<a {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-4 py-2 border rounded-md font-semibold text-xs uppercase tracking-widest shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition ease-in-out duration-150 $classes"]) }}>
    {{ $slot }}
</a>
