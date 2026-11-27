@use('App\Enums\PaymentMethod')
@use('App\Support\Money')

<x-app-layout>
    <x-slot name="title">Caja</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Caja</h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('billing._tabs')

        <x-wallet-info class="mb-6 max-w-md" />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card :title="$current ? 'Caja abierta' : 'Caja cerrada'">
                @if ($current)
                    <p class="text-sm text-gray-600">Abierta por {{ $current->opener->name }} el {{ $current->opened_at->format('d/m/Y H:i') }}</p>
                    <dl class="mt-4 space-y-1 text-sm">
                        <div class="flex justify-between"><dt>Apertura</dt><dd>{{ money($current->opening_amount) }}</dd></div>
                        @foreach (PaymentMethod::cases() as $method)
                            <div class="flex justify-between"><dt>{{ $method->label() }}</dt><dd>{{ money($totalsByMethod[$method->value] ?? 0) }}</dd></div>
                        @endforeach
                        <div class="flex justify-between border-t border-gray-100 pt-2 font-semibold"><dt>Efectivo esperado</dt><dd>{{ money(Money::fromCents($expectedCents)) }}</dd></div>
                    </dl>
                    @can('close', $current)
                        <form method="POST" action="{{ route('cash.close', $current) }}" class="mt-6 space-y-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <x-input-label for="counted_amount" value="Efectivo contado" />
                                <x-text-input id="counted_amount" name="counted_amount" type="number" step="0.01" min="0" class="mt-1 block w-full" required />
                                <x-input-error :messages="$errors->get('counted_amount')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="notes" value="Observaciones" />
                                <x-textarea id="notes" name="notes" class="mt-1 block w-full" rows="2" />
                            </div>
                            <x-danger-button class="w-full justify-center">Cerrar caja</x-danger-button>
                        </form>
                    @endcan
                @else
                    @can('open', App\Models\CashSession::class)
                        <form method="POST" action="{{ route('cash.open') }}" class="space-y-3">
                            @csrf
                            <div>
                                <x-input-label for="opening_amount" value="Monto inicial en efectivo" />
                                <x-text-input id="opening_amount" name="opening_amount" type="number" step="0.01" min="0" value="0" class="mt-1 block w-full" required />
                                <x-input-error :messages="$errors->get('opening_amount')" class="mt-2" />
                            </div>
                            <x-primary-button class="w-full justify-center">Abrir caja</x-primary-button>
                        </form>
                    @endcan
                @endif
            </x-card>

            <x-card title="Cierres anteriores" class="lg:col-span-2" :padding="false">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Cierre</th>
                                <th class="px-6 py-3">Responsable</th>
                                <th class="px-6 py-3 text-right">Esperado</th>
                                <th class="px-6 py-3 text-right">Contado</th>
                                <th class="px-6 py-3 text-right">Diferencia</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($history as $session)
                                @php($difference = $session->differenceCents())
                                <tr>
                                    <td class="px-6 py-3 whitespace-nowrap">{{ $session->closed_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-6 py-3">{{ $session->closer?->name }}</td>
                                    <td class="px-6 py-3 text-right">{{ money($session->expected_amount) }}</td>
                                    <td class="px-6 py-3 text-right">{{ money($session->counted_amount) }}</td>
                                    <td @class(['px-6 py-3 text-right font-medium', 'text-green-700' => $difference === 0, 'text-red-600' => $difference !== 0])>{{ money(Money::fromCents($difference)) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">Aún no hay cierres de caja.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
