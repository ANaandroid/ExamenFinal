<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Invoice;
use App\Services\Billing\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function store(PaymentRequest $request, Invoice $invoice, PaymentService $payments): RedirectResponse
    {
        Gate::authorize('pay', $invoice);

        $payments->register($invoice, $request->method(), $request->cents('amount'), $request->user(), $request->validated('reference'));

        return back()->with('success', 'Pago registrado.');
    }
}
