<?php

namespace App\Http\Controllers;

use App\Http\Requests\CounterSaleRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Venta directa de mostrador, sin cita.
 */
class CounterSaleController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Invoice::class);

        return view('billing.counter-sale', [
            'products' => Product::query()->active()->withStock()->orderBy('name')->get(),
            'clients' => Client::query()->orderBy('last_name')->get(['id', 'first_name', 'last_name']),
        ]);
    }

    public function store(CounterSaleRequest $request, InvoiceService $invoices): RedirectResponse
    {
        Gate::authorize('create', Invoice::class);

        $invoice = $invoices->counterSale(
            $request->filled('client_id') ? Client::find($request->integer('client_id')) : null,
            $request->validated('customer_name'),
            $request->lines(),
            $request->cents('discount'),
            $request->user(),
            $request->payment(),
        );

        return to_route('invoices.show', $invoice)->with('success', "Venta registrada: {$invoice->code()}.");
    }
}
