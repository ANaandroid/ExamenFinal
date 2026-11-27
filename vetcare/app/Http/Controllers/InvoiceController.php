<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceRequest;
use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        // Los comodines de LIKE (% y _) no tienen sentido en un nombre: se descartan.
        $search = trim(str_replace(['%', '_'], '', (string) $request->input('search')));

        $invoices = Invoice::query()
            ->with('payments')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('customer_name', 'like', "%{$search}%")
                ->when(ctype_digit($search), fn ($n) => $n->orWhere('number', (int) $search))))
            ->latest('id')
            ->paginate(config('vetcare.per_page.invoices'))
            ->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Invoice::class);

        $invoice = $this->invoices->issueFromCharges(
            Client::findOrFail($request->integer('client_id')),
            $request->chargeIds(),
            $request->cents('discount'),
            $request->user(),
        );

        return to_route('invoices.show', $invoice)->with('success', "Comprobante {$invoice->code()} emitido.");
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['items', 'payments.receiver', 'issuer', 'voider', 'client']);

        return view('invoices.show', compact('invoice'));
    }

    public function pdf(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['items', 'payments', 'issuer', 'client']);

        return Pdf::loadView('invoices.pdf', ['invoice' => $invoice, 'clinic' => config('vetcare.clinic')])
            ->download("comprobante-{$invoice->code()}.pdf");
    }

    public function void(VoidInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('void', $invoice);

        $this->invoices->void($invoice, $request->string('void_reason'), $request->user());

        return back()->with('success', "Comprobante {$invoice->code()} anulado.");
    }
}
