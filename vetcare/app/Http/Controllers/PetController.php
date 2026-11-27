<?php

namespace App\Http\Controllers;

use App\Enums\PetSpecies;
use App\Http\Requests\PetRequest;
use App\Models\Client;
use App\Models\Pet;
use App\Services\PetProfileService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PetController extends Controller
{
    public function __construct(private readonly PetProfileService $profiles) {}

    private const RECENT_APPOINTMENTS = 10;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pet::class);

        $pets = Pet::query()
            ->visibleTo($request->user())
            ->with('client')
            ->search($request->input('search'))
            ->when($request->filled('species'), fn ($q) => $q->where('species', $request->enum('species', PetSpecies::class)))
            ->orderBy('name')
            ->paginate(config('vetcare.per_page.pets'))
            ->withQueryString();

        return view('pets.index', compact('pets'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Pet::class);

        return view('pets.create', [
            'pet' => new Pet(['client_id' => $request->integer('client_id') ?: null]),
            'clients' => $this->clientOptions($request),
        ]);
    }

    public function store(PetRequest $request): RedirectResponse
    {
        Gate::authorize('create', Pet::class);

        $pet = $this->profiles->create($request->petAttributes(), $request->file('photo'));

        return to_route('pets.show', $pet)->with('success', "{$pet->name} fue registrado correctamente.");
    }

    public function show(Pet $pet): View
    {
        Gate::authorize('view', $pet);

        $pet->load(['client', 'vaccinations.veterinarian.user', 'medicalRecords.veterinarian.user']);

        $appointments = $pet->appointments()
            ->with(['service', 'veterinarian.user'])
            ->latest('starts_at')
            ->limit(self::RECENT_APPOINTMENTS)
            ->get();

        return view('pets.show', compact('pet', 'appointments'));
    }

    /** Código QR imprimible que lleva a la página pública de la mascota. */
    public function qr(Pet $pet): View
    {
        Gate::authorize('view', $pet);

        return view('pets.qr', [
            'pet' => $pet,
            'publicUrl' => route('pets.public', $pet),
        ]);
    }

    public function edit(Request $request, Pet $pet): View
    {
        Gate::authorize('update', $pet);

        return view('pets.edit', [
            'pet' => $pet,
            'clients' => $this->clientOptions($request),
        ]);
    }

    public function update(PetRequest $request, Pet $pet): RedirectResponse
    {
        Gate::authorize('update', $pet);

        $this->profiles->update($pet, $request->petAttributes(), $request->file('photo'));

        return to_route('pets.show', $pet)->with('success', 'Datos de la mascota actualizados.');
    }

    public function destroy(Pet $pet): RedirectResponse
    {
        Gate::authorize('delete', $pet);

        // Borrado lógico: se conserva la foto y el historial por si se restaura.
        $pet->delete();

        return to_route('pets.index')->with('success', 'Mascota eliminada.');
    }

    /**
     * Lista de dueños para el selector (solo la ve el personal).
     *
     * @return Collection<int, Client>
     */
    private function clientOptions(Request $request): Collection
    {
        if (! $request->user()->isStaff()) {
            return new Collection;
        }

        return Client::query()->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'document_number']);
    }
}
