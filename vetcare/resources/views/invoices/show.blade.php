@use('App\Enums\PaymentMethod')
@use('App\Support\Money')

<x-app-layout>
    <x-slot name="title">Comprobante {{ $invoice->code() }}</x-slot>
    <x-slot name="header">
        @php($status = $invoice->status())
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Comprobante {{ $invoice->code() }}
                <span class="ms-2 rounded-full px-2 py-0.5 align-middle text-xs {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
            </h2>
            <p class="text-sm text-gray-500">{{ $invoice->customer_name }} · {{ $invoice->issued_at->format('d/m/Y H:i') }} · emitido por {{ $invoice->issuer->name }}</p>
        </div>
        <div class="flex gap-2">
            <x-link-button variant="secondary" :href="route('invoices.index')">Volver</x-link-button>
            <x-link-button variant="secondary" :href="route('invoices.pdf', $invoice)">PDF</x-link-button>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($invoice->isVoided())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    Anulado el {{ $invoice->voided_at->format('d/m/Y H:i') }} por {{ $invoice->voider?->name }}. Motivo: {{ $invoice->void_reason }}
                </div>
            @endif

            <x-card title="Detalle" :padding="false">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr><th class="px-6 py-2">Descripción</th><th class="px-6 py-2 text-right">Cant.</th><th class="px-6 py-2 text-right">P. unit.</th><th class="px-6 py-2 text-right">Importe</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="px-6 py-2">{{ $item->description }}</td>
                                <td class="px-6 py-2 text-right">{{ (float) $item->quantity }}</td>
                                <td class="px-6 py-2 text-right">{{ money($item->unit_price) }}</td>
                                <td class="px-6 py-2 text-right">{{ money($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="text-right">
                        <tr><td colspan="3" class="px-6 pt-3">Subtotal</td><td class="px-6 pt-3">{{ money($invoice->subtotal) }}</td></tr>
                        <tr><td colspan="3" class="px-6">Descuento</td><td class="px-6">− {{ money($invoice->discount) }}</td></tr>
                        <tr class="font-semibold"><td colspan="3" class="px-6 pb-3">Total</td><td class="px-6 pb-3">{{ money($invoice->total) }}</td></tr>
                    </tfoot>
                </table>
            </x-card>

            <x-card title="Pagos" :padding="false">
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($invoice->payments as $payment)
                        <li class="flex justify-between px-6 py-2">
                            <span>{{ $payment->created_at->format('d/m/Y H:i') }} · {{ $payment->method->label() }}{{ $payment->reference ? ' · '.$payment->reference : '' }} · {{ $payment->receiver->name }}</span>
                            <span @class(['font-medium', 'text-red-600' => $payment->amount < 0])>{{ money($payment->amount) }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-4 text-gray-500">Sin pagos.</li>
                    @endforelse
                </ul>
                <p class="border-t border-gray-100 px-6 py-3 text-right text-sm font-semibold">Saldo: {{ money(Money::fromCents(max($invoice->balanceCents(), 0))) }}</p>
            </x-card>
        </div>

        <div class="space-y-6">
            @if ($invoice->status() !== App\Enums\InvoiceStatus::Paid && ! $invoice->isVoided())
                <x-wallet-info />
            @endif
            @can('pay', $invoice)
                <x-card title="Registrar pago">
                    <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="space-y-3">
                        @csrf
                        <x-select name="method" class="block w-full" required>
                            @foreach (PaymentMethod::cases() as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-text-input name="amount" type="number" step="0.01" min="0.01" class="block w-full" :value="Money::fromCents($invoice->balanceCents())" required />
                        <x-text-input name="reference" placeholder="N.º de operación (opcional)" class="block w-full" />
                        <x-input-error :messages="array_merge($errors->get('amount'), $errors->get('method'))" />
                        <x-primary-button class="w-full justify-center">Cobrar</x-primary-button>
                    </form>
                </x-card>
            @endcan

            @can('void', $invoice)
                <x-card title="Anular comprobante">
                    <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="space-y-3" onsubmit="return confirm('¿Anular este comprobante? Se devolverá el dinero y el stock.')">
                        @csrf
                        @method('PATCH')
                        <x-text-input name="void_reason" placeholder="Motivo" class="block w-full" required />
                        <x-input-error :messages="$errors->get('void_reason')" />
                        <x-danger-button class="w-full justify-center">Anular</x-danger-button>
                    </form>
                </x-card>
            @endcan
        </div>
    </div>
</x-app-layout>
