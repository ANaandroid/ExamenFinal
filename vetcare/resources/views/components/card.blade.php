@props(['title' => null, 'padding' => true])

<div {{ $attributes->merge(['class' => 'bg-white shadow-sm sm:rounded-lg overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <h3 class="font-semibold text-gray-800">{{ $title }}</h3>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div @class(['p-6' => $padding])>
        {{ $slot }}
    </div>
</div>
