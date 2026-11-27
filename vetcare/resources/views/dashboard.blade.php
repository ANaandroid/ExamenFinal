<x-app-layout>
    <x-slot name="title">Panel</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Hola, {{ auth()->user()->name }}</h2>
            <p class="text-sm text-gray-500">{{ ucfirst(now()->translatedFormat('l d \d\e F \d\e Y')) }}</p>
        </div>
        <x-link-button :href="route('appointments.create')">+ Nueva cita</x-link-button>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        {{-- Indicadores --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @php
                $cards = [
                    ['label' => $vet ? 'Mis citas hoy' : 'Citas hoy', 'value' => $stats['today'], 'color' => 'text-indigo-600'],
                    ['label' => 'Por confirmar', 'value' => $stats['pending'], 'color' => 'text-yellow-600'],
                    ['label' => 'Clientes', 'value' => $stats['clients'], 'color' => 'text-gray-800'],
                    ['label' => 'Mascotas', 'value' => $stats['pets'], 'color' => 'text-gray-800'],
                    ['label' => 'Ingresos del mes', 'value' => money($stats['month_income']), 'color' => 'text-green-600'],
                ];
            @endphp
            @foreach ($cards as $card)
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                    <p class="mt-1 text-2xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Agenda del día --}}
            <x-card :title="$vet ? 'Mi agenda de hoy' : 'Agenda de hoy'" :padding="false" class="lg:col-span-2">
                <x-slot name="actions">
                    <a href="{{ route('appointments.calendar') }}" class="text-sm text-indigo-600 hover:underline">Ver calendario</a>
                </x-slot>
                <ul class="divide-y divide-gray-100">
                    @forelse ($todayAppointments as $a)
                        <li>
                            <a href="{{ route('appointments.show', $a) }}" class="flex items-center gap-4 px-6 py-3 hover:bg-gray-50">
                                <div class="w-14 text-center">
                                    <div class="text-lg font-semibold text-gray-800">{{ $a->starts_at->format('H:i') }}</div>
                                    <div class="text-xs text-gray-400">{{ $a->ends_at->format('H:i') }}</div>
                                </div>
                                <div class="h-10 w-1 rounded" style="background-color: {{ $a->veterinarian->color }}"></div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-gray-800 truncate">{{ $a->pet->name }} <span class="text-gray-400 font-normal">· {{ $a->pet->client->full_name }}</span></p>
                                    <p class="text-sm text-gray-500 truncate">{{ $a->service->name }} — {{ $a->veterinarian->name }}</p>
                                </div>
                                <x-status-badge :appointment="$a" />
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-gray-500">No hay citas programadas para hoy.</li>
                    @endforelse
                </ul>
            </x-card>

            {{-- Vacunas por vencer --}}
            <x-card :title="'Vacunas por vencer ('.$alertDays.' días)'" :padding="false">
                <ul class="divide-y divide-gray-100">
                    @forelse ($dueVaccinations as $v)
                        <li class="flex items-center justify-between gap-3 px-6 py-3">
                            <a href="{{ route('pets.show', $v->pet) }}" class="block min-w-0 hover:text-indigo-600">
                                <p class="font-medium text-gray-800">{{ $v->pet->name }} <span class="text-sm text-gray-400">· {{ $v->name }}</span></p>
                                <p class="text-sm text-gray-500">
                                    {{ $v->next_dose_at->format('d/m/Y') }} ({{ $v->next_dose_at->diffForHumans() }})
                                    — {{ $v->pet->client->phone }}
                                </p>
                            </a>
                            <x-whatsapp-button :url="$vaccinationLinks[$v->id]" label="Avisar" class="shrink-0" />
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-gray-500">Ninguna vacuna vence pronto.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>

        @if ($lowStockProducts->isNotEmpty() || $expiringBatches->isNotEmpty())
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card title="Stock bajo" :padding="false">
                    <x-slot name="actions">
                        <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-sm text-indigo-600 hover:underline">Ver todos</a>
                    </x-slot>
                    <ul class="divide-y divide-gray-100 text-sm">
                        @forelse ($lowStockProducts as $product)
                            <li class="flex justify-between px-6 py-3">
                                <a href="{{ route('products.show', $product) }}" class="font-medium text-gray-800 hover:text-indigo-600">{{ $product->name }}</a>
                                <span class="text-red-600">{{ (float) $product->stock() }} / mín. {{ (float) $product->min_stock }} {{ $product->unit }}</span>
                            </li>
                        @empty
                            <li class="px-6 py-6 text-center text-gray-500">Todo el stock está sobre el mínimo.</li>
                        @endforelse
                    </ul>
                </x-card>
                <x-card :title="'Lotes por vencer ('.config('vetcare.inventory.expiry_alert_days').' días)'" :padding="false">
                    <ul class="divide-y divide-gray-100 text-sm">
                        @forelse ($expiringBatches as $batch)
                            <li class="flex justify-between px-6 py-3">
                                <a href="{{ route('products.show', $batch->product) }}" class="font-medium text-gray-800 hover:text-indigo-600">{{ $batch->product->name }} · {{ $batch->batch_number }}</a>
                                <span @class(['text-red-600' => $batch->isExpired(), 'text-amber-600' => ! $batch->isExpired()])>
                                    {{ $batch->isExpired() ? 'Vencido' : 'Vence' }} {{ $batch->expires_at->format('d/m/Y') }} · {{ (float) $batch->stock() }}
                                </span>
                            </li>
                        @empty
                            <li class="px-6 py-6 text-center text-gray-500">Ningún lote vence pronto.</li>
                        @endforelse
                    </ul>
                </x-card>
            </div>
        @endif
    </div>
</x-app-layout>
