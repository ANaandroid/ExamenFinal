<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChargeRequest;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Product;
use App\Services\Billing\ChargeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Cuentas por cobrar: cargos pendientes agrupados por cliente.
 */
class ChargeController extends Controller
{
    public function __construct(private readonly ChargeService $charges) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Charge::class);

        $clients = Client::query()
            ->whereHas('charges', fn (Builder $q) => $q->pending())
            ->withCount(['charges as pending_count' => fn (Builder $q) => $q->pending()])
            ->withSum(['charges as pending_total' => fn (Builder $q) => $q->pending()], 'total')
            ->orderBy('last_name')
            ->get();

        return view('billing.index', compact('clients'));
    }

    public function show(Request $request, Client $client): View
    {
        Gate::authorize('viewAny', Charge::class);

        return view('billing.client', [
            'client' => $client->load('pets'),
            'charges' => $client->charges()->pending()->with('pet')->orderBy('id')->get(),
            'products' => Product::query()->active()->withStock()->orderBy('name')->get(),
        ]);
    }

    public function store(ChargeRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('create', Charge::class);

        $this->charges->addProduct(
            $client,
            $request->filled('pet_id') ? Pet::find($request->integer('pet_id')) : null,
            Product::findOrFail($request->integer('product_id')),
            (float) $request->input('quantity'),
            $request->user(),
        );

        return back()->with('success', 'Producto agregado a la cuenta.');
    }

    public function destroy(Request $request, Charge $charge): RedirectResponse
    {
        Gate::authorize('delete', $charge);

        $this->charges->removePending($charge, $request->user());

        return back()->with('success', 'Cargo eliminado.');
    }
}
