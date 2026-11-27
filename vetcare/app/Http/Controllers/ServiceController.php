<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Service::class);

        return view('services.index', [
            'services' => Service::query()->withCount('appointments')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Service::class);

        return view('services.create', ['service' => new Service]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        Service::create($request->validated());

        return to_route('services.index')->with('success', 'Servicio creado.');
    }

    public function edit(Service $service): View
    {
        Gate::authorize('update', $service);

        return view('services.edit', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->update($request->validated());

        return to_route('services.index')->with('success', 'Servicio actualizado.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        Gate::authorize('delete', $service);

        // Un servicio con citas no se borra (rompería el historial): se desactiva.
        if ($service->appointments()->exists()) {
            $service->update(['active' => false]);

            return back()->with('success', 'El servicio tiene citas registradas, así que se desactivó en lugar de eliminarse.');
        }

        $service->delete();

        return to_route('services.index')->with('success', 'Servicio eliminado.');
    }
}
