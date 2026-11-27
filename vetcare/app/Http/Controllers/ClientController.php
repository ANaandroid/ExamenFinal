<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientController extends Controller
{
    /** Cantidad de citas recientes que se muestran en la ficha del cliente. */
    private const RECENT_APPOINTMENTS = 10;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Client::class);

        $clients = Client::query()
            ->search($request->input('search'))
            ->withCount('pets')
            ->orderBy('last_name')
            ->paginate(config('vetcare.per_page.clients'))
            ->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create(): View
    {
        Gate::authorize('create', Client::class);

        return view('clients.create', ['client' => new Client]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Gate::authorize('create', Client::class);

        $client = Client::create($request->validated());

        return to_route('clients.show', $client)
            ->with('success', 'Cliente registrado. Ahora puedes agregar sus mascotas.');
    }

    public function show(Client $client): View
    {
        Gate::authorize('view', $client);

        $client->load(['pets' => fn ($q) => $q->orderBy('name'), 'user']);

        $appointments = $client->appointments()
            ->with(['pet', 'service', 'veterinarian.user'])
            ->latest('starts_at')
            ->limit(self::RECENT_APPOINTMENTS)
            ->get();

        return view('clients.show', compact('client', 'appointments'));
    }

    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.edit', compact('client'));
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $client->update($request->validated());

        return to_route('clients.show', $client)->with('success', 'Datos del cliente actualizados.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);

        $client->delete();

        return to_route('clients.index')->with('success', 'Cliente eliminado.');
    }
}
