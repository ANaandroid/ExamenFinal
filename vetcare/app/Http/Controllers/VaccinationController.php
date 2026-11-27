<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Enums\VaccinationType;
use App\Http\Requests\VaccinationRequest;
use App\Models\Pet;
use App\Models\Product;
use App\Models\Vaccination;
use App\Services\VaccinationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VaccinationController extends Controller
{
    public function __construct(private readonly VaccinationService $vaccinations) {}

    public function create(Pet $pet): View
    {
        Gate::authorize('create', [Vaccination::class, $pet]);

        return view('vaccinations.create', [
            'pet' => $pet,
            'vaccination' => new Vaccination(['type' => VaccinationType::Vaccine, 'applied_at' => today()]),
            'products' => Product::query()
                ->active()
                ->whereIn('type', ProductType::applicable())
                ->withStock()
                ->with(['batches' => fn ($q) => $q->inStock()->withStock()->orderBy('expires_at')])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(VaccinationRequest $request, Pet $pet): RedirectResponse
    {
        Gate::authorize('create', [Vaccination::class, $pet]);

        $vaccination = $this->vaccinations->record(
            $pet,
            $request->vaccinationAttributes(),
            $request->user(),
            $request->isFinalDose(),
            $request->product(),
            $request->batch(),
        );

        return to_route('pets.show', $pet)->with('success', "{$vaccination->type->label()} registrada en el carnet de {$pet->name}.");
    }

    public function edit(Vaccination $vaccination): View
    {
        Gate::authorize('update', $vaccination);

        $vaccination->load('pet');

        return view('vaccinations.edit', ['vaccination' => $vaccination, 'pet' => $vaccination->pet]);
    }

    public function update(VaccinationRequest $request, Vaccination $vaccination): RedirectResponse
    {
        Gate::authorize('update', $vaccination);

        $this->vaccinations->update($vaccination, $request->vaccinationAttributes(), $request->isFinalDose());

        return to_route('pets.show', $vaccination->pet_id)->with('success', 'Registro del carnet actualizado.');
    }

    public function destroy(Vaccination $vaccination): RedirectResponse
    {
        Gate::authorize('delete', $vaccination);

        try {
            $this->vaccinations->delete($vaccination, request()->user());
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first());
        }

        return to_route('pets.show', $vaccination->pet_id)->with('success', 'Registro eliminado del carnet.');
    }
}
