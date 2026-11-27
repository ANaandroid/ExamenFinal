<?php

namespace App\Http\Controllers;

use App\Enums\PetSpecies;
use App\Http\Requests\PetRequest;
use App\Models\Client;
use App\Models\Pet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PetController extends Controller
{
    private const PHOTO_DIRECTORY = 'pets';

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
            ->paginate(12)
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

        $pet = Pet::create([
            ...$request->petAttributes(),
            'photo_path' => $this->storePhoto($request->file('photo')),
        ]);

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

        $attributes = $request->petAttributes();

        if ($request->hasFile('photo')) {
            $this->deletePhoto($pet);
            $attributes['photo_path'] = $this->storePhoto($request->file('photo'));
        }

        $pet->update($attributes);

        return to_route('pets.show', $pet)->with('success', 'Datos de la mascota actualizados.');
    }

    public function destroy(Pet $pet): RedirectResponse
    {
        Gate::authorize('delete', $pet);

        // Borrado lógico: se conserva la foto y el historial por si se restaura.
        $pet->delete();

        return to_route('pets.index')->with('success', 'Mascota eliminada.');
    }

    private function storePhoto(?UploadedFile $photo): ?string
    {
        return $photo?->store(self::PHOTO_DIRECTORY, 'public') ?: null;
    }

    private function deletePhoto(Pet $pet): void
    {
        if ($pet->photo_path) {
            Storage::disk('public')->delete($pet->photo_path);
        }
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
