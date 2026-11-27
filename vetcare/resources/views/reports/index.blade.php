@use('App\Enums\ReportType')

<x-app-layout>
    <x-slot name="title">Reportes</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reportes</h2>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <x-input-label for="from" value="Desde" />
                <x-text-input id="from" name="from" type="date" :value="$range->from->toDateString()" />
            </div>
            <div>
                <x-input-label for="to" value="Hasta" />
                <x-text-input id="to" name="to" type="date" :value="$range->to->toDateString()" />
            </div>
            <x-primary-button>Filtrar</x-primary-button>
        </form>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach (ReportType::cases() as $type)
                @php($rows = $reports[$type->value])
                <x-card :title="$type->label()">
                    <x-slot name="actions">
                        <a href="{{ route('reports.export', ['report' => $type, 'from' => $range->from->toDateString(), 'to' => $range->to->toDateString()]) }}"
                           class="text-sm text-indigo-600 hover:underline">Exportar CSV</a>
                    </x-slot>

                    @if (collect($rows)->sum(fn ($row) => $row[1]) > 0)
                        <div class="h-64"><canvas data-chart="{{ $type->value }}" aria-label="{{ $type->label() }}"></canvas></div>
                    @else
                        <p class="py-10 text-center text-sm text-gray-500">Sin datos en este rango.</p>
                    @endif

                    <table class="mt-4 min-w-full text-sm">
                        <thead class="text-left text-xs uppercase text-gray-500">
                            <tr>
                                @foreach ($type->headers() as $header)
                                    <th class="py-1">{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($rows as $row)
                                <tr>
                                    @foreach ($row as $i => $value)
                                        @php($isMoney = ($type === ReportType::Income && $i === 1) || ($type === ReportType::TopServices && $i === 2))
                                        <td class="py-1">{{ $isMoney ? money($value) : $value }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-card>
            @endforeach
        </div>
    </div>

    <script id="report-data" type="application/json">@json(['currency' => config('vetcare.currency'), 'reports' => $reports])</script>
    @vite('resources/js/reports.js')
</x-app-layout>
