@props(['icon' => 'inbox', 'title', 'message' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
        <x-icon :name="$icon" class="h-6 w-6" />
    </div>
    <h3 class="mt-4 font-semibold text-gray-800 dark:text-gray-100">{{ $title }}</h3>
    @if ($message)
        <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ $message }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
