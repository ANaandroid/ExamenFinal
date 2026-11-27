@use('App\Support\Navigation')

{{-- Menú lateral: cajón en el celular, fijo y contraíble en escritorio. --}}
<aside class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col border-e border-gray-200 bg-white transition-all duration-200 dark:border-gray-800 dark:bg-gray-900 lg:translate-x-0"
       :class="[drawer ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-20' : 'lg:w-64']"
       x-cloak aria-label="Menú principal">
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-gray-200 px-4 dark:border-gray-800">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 overflow-hidden">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600">
                <x-application-logo class="h-6 w-6 fill-current text-white" />
            </span>
            <span class="text-lg font-bold text-gray-800 dark:text-white" :class="collapsed && 'lg:hidden'">VetCare</span>
        </a>
        <button type="button" class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 lg:hidden" @click="drawer = false" aria-label="Cerrar menú">
            <x-icon name="x-mark" class="h-5 w-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
        @foreach ($sections as $section)
            <div>
                <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500" :class="collapsed && 'lg:invisible'">{{ $section['label'] }}</p>
                <ul class="space-y-1">
                    @foreach ($section['items'] as $item)
                        @php($active = Navigation::isActive($item['match']))
                        <li>
                            <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @if ($active) aria-current="page" @endif
                               @class([
                                   'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                   'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' => $active,
                                   'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white' => ! $active,
                               ])
                               :class="collapsed && 'lg:justify-center'">
                                <x-icon :name="$item['icon']" @class(['h-5 w-5', 'text-indigo-600 dark:text-indigo-400' => $active, 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-200' => ! $active]) />
                                <span :class="collapsed && 'lg:hidden'">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>
