<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StaffRequest;
use App\Models\User;
use App\Models\Veterinarian;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staff) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $members = User::query()
            ->role(array_map(fn (UserRole $r) => $r->value, UserRole::staff()))
            ->with(['roles', 'veterinarian'])
            ->orderByDesc('active')
            ->orderBy('name')
            ->get();

        return view('staff.index', compact('members'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('staff.create', [
            'member' => new User(['active' => true]),
            'profile' => new Veterinarian,
            'role' => null,
        ]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $member = $this->staff->create($request->userAttributes(), $request->role(), $request->veterinarianAttributes());

        $redirect = $member->isVeterinarian() ? to_route('staff.schedule.edit', $member) : to_route('staff.index');

        return $redirect->with('success', "{$member->name} fue registrado como {$request->role()->label()}.");
    }

    public function edit(User $staff): View
    {
        Gate::authorize('update', $staff);

        return view('staff.edit', [
            'member' => $staff,
            'profile' => $staff->veterinarian ?? new Veterinarian,
            'role' => $staff->role(),
        ]);
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        Gate::authorize('update', $staff);

        $this->staff->update($staff, $request->userAttributes(), $request->role(), $request->user(), $request->veterinarianAttributes());

        return to_route('staff.index')->with('success', 'Datos del personal actualizados.');
    }
}
