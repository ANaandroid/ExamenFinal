<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $clients = Client::query()
            ->search($request->search)
            ->withCount('pets')
            ->orderBy('last_name')
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('clients.create', ['client' => new Client]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = Client::create($this->validated($request));

        return redirect()->route('clients.show', $client)
            ->with('success', 'Cliente registrado. Ahora puedes agregar sus mascotas.');
    }

    public function show(Client $client): View
    {
        $client->load(['pets' => fn ($q) => $q->orderBy('name'), 'user']);

        $appointments = $client->appointments()
            ->with(['pet', 'service', 'veterinarian.user'])
            ->latest('starts_at')
            ->limit(10)
            ->get();

        return view('clients.show', compact('client', 'appointments'));
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $client->update($this->validated($request, $client));

        return redirect()->route('clients.show', $client)->with('success', 'Datos del cliente actualizados.');
    }

    public function destroy(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_RECEPTION]), 403);

        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Cliente eliminado.');
    }

    private function validated(Request $request, ?Client $client = null): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'document_number' => ['nullable', 'string', 'max:20', Rule::unique('clients')->ignore($client)],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
