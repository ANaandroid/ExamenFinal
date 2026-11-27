<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetController extends Controller
{
    public function index(Request $request): View
    {
        $pets = Pet::query()
            ->visibleTo($request->user())
            ->with('client')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = $request->search;
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('breed', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($c) => $c->search($term)));
            })
            ->when($request->filled('species'), fn ($q) => $q->where('species', $request->species))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('pets.index', ['pets' => $pets, 'species' => Pet::SPECIES]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Pet::class);

        return view('pets.create', [
            'pet' => new Pet(['client_id' => $request->integer('client_id') ?: null, 'sex' => 'macho']),
            'clients' => $this->clientOptions($request),
            'species' => Pet::SPECIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Pet::class);

        $data = $this->validated($request);
        $data['photo_path'] = $request->file('photo')?->store('pets', 'public');
        unset($data['photo']);

        $pet = Pet::create($data);

        return redirect()->route('pets.show', $pet)->with('success', "{$pet->name} fue registrado correctamente.");
    }

    public function show(Pet $pet): View
    {
        Gate::authorize('view', $pet);

        $pet->load([
            'client',
            'vaccinations.veterinarian.user',
            'medicalRecords.veterinarian.user',
        ]);

        $appointments = $pet->appointments()
            ->with(['service', 'veterinarian.user'])
            ->latest('starts_at')
            ->limit(10)
            ->get();

        return view('pets.show', compact('pet', 'appointments'));
    }

    public function edit(Request $request, Pet $pet): View
    {
        Gate::authorize('update', $pet);

        return view('pets.edit', [
            'pet' => $pet,
            'clients' => $this->clientOptions($request),
            'species' => Pet::SPECIES,
        ]);
    }

    public function update(Request $request, Pet $pet): RedirectResponse
    {
        Gate::authorize('update', $pet);

        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            if ($pet->photo_path) {
                Storage::disk('public')->delete($pet->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('pets', 'public');
        }
        unset($data['photo']);

        $pet->update($data);

        return redirect()->route('pets.show', $pet)->with('success', 'Datos de la mascota actualizados.');
    }

    public function destroy(Pet $pet): RedirectResponse
    {
        Gate::authorize('delete', $pet);

        $pet->delete();

        return redirect()->route('pets.index')->with('success', 'Mascota eliminada.');
    }

    private function validated(Request $request): array
    {
        $user = $request->user();

        // El cliente solo puede registrar mascotas a su propio nombre.
        if ($user->isClient()) {
            $request->merge(['client_id' => $user->client?->id]);
        }

        $data = $request->validate([
            'client_id' => ['required', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::in(array_keys(Pet::SPECIES))],
            'breed' => ['nullable', 'string', 'max:100'],
            'sex' => ['required', Rule::in(['macho', 'hembra'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'color' => ['nullable', 'string', 'max:50'],
            'sterilized' => ['boolean'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'deceased' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $data['sterilized'] = $request->boolean('sterilized');
        $data['deceased'] = $user->isStaff() && $request->boolean('deceased');

        return $data;
    }

    private function clientOptions(Request $request)
    {
        return $request->user()->isStaff()
            ? Client::orderBy('last_name')->get(['id', 'first_name', 'last_name', 'document_number'])
            : collect();
    }
}
