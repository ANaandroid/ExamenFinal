@props(['title' => null, 'padding' => true])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200/70 dark:bg-gray-900 dark:ring-gray-800']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
            <h3 class="font-semibold text-gray-800 dark:text-gray-100">{{ $title }}</h3>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div @class(['p-5 sm:p-6' => $padding])>
        {{ $slot }}
    </div>
</div>
