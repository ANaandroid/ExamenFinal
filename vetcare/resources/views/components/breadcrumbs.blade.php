@props(['items'])

<nav aria-label="Migas de pan" {{ $attributes->merge(['class' => 'flex min-w-0 items-center text-sm']) }}>
    <ol class="flex min-w-0 items-center gap-1 overflow-hidden">
        @foreach ($items as $crumb)
            <li class="flex min-w-0 items-center gap-1">
                @unless ($loop->first)
                    <x-icon name="chevron-right" class="h-3.5 w-3.5 text-gray-400" />
                @endunless
                @if ($crumb['url'] && ! $loop->last)
                    <a href="{{ $crumb['url'] }}" class="truncate text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400">{{ $crumb['label'] }}</a>
                @else
                    <span @class(['truncate', 'font-medium text-gray-800 dark:text-gray-100' => $loop->last, 'text-gray-500 dark:text-gray-400' => ! $loop->last])
                          @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
