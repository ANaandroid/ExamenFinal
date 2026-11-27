<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScheduleRequest;
use App\Models\User;
use App\Services\VeterinarianScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StaffScheduleController extends Controller
{
    public function edit(User $staff): View
    {
        Gate::authorize('manageSchedule', $staff);

        $staff->load('veterinarian.schedules');

        return view('staff.schedule', ['member' => $staff]);
    }

    public function update(ScheduleRequest $request, User $staff, VeterinarianScheduleService $schedules): RedirectResponse
    {
        Gate::authorize('manageSchedule', $staff);

        $schedules->replace($staff->veterinarian, $request->blocks());

        return to_route('staff.index')->with('success', "Horario de {$staff->name} actualizado.");
    }
}
