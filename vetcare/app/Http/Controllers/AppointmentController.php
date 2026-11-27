<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\Veterinarian;
use App\Services\AppointmentScheduler;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Al veterinario se le muestran por defecto solo sus citas.
        $vetFilter = $request->input('veterinarian_id');
        if ($vetFilter === null && $user->hasRole(User::ROLE_VET) && $user->veterinarian) {
            $vetFilter = $user->veterinarian->id;
        }

        $appointments = Appointment::query()
            ->visibleTo($user)
            ->with(['pet.client', 'veterinarian.user', 'service'])
            ->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->date))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($vetFilter, fn ($q) => $q->where('veterinarian_id', $vetFilter))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = $request->search;
                $q->whereHas('pet', fn ($p) => $p->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($c) => $c->search($term))));
            })
            ->when(! $request->filled('date') && ! $request->boolean('history'),
                fn ($q) => $q->where('starts_at', '>=', today()))
            ->orderBy('starts_at', $request->boolean('history') ? 'desc' : 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('appointments.index', [
            'appointments' => $appointments,
            'veterinarians' => Veterinarian::with('user')->where('active', true)->get(),
            'statuses' => Appointment::STATUSES,
            'vetFilter' => $vetFilter,
        ]);
    }

    public function calendar(): View
    {
        return view('appointments.calendar', [
            'veterinarians' => Veterinarian::with('user')->where('active', true)->get(),
        ]);
    }

    /** Eventos para FullCalendar. */
    public function events(Request $request): JsonResponse
    {
        $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'veterinarian_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();

        $events = Appointment::query()
            ->visibleTo($user)
            ->with(['pet', 'service', 'veterinarian.user'])
            ->whereBetween('starts_at', [
                Carbon::parse($request->start)->format('Y-m-d H:i:s'),
                Carbon::parse($request->end)->format('Y-m-d H:i:s'),
            ])
            ->where('status', '!=', Appointment::STATUS_CANCELLED)
            ->when($request->filled('veterinarian_id'), fn ($q) => $q->where('veterinarian_id', $request->veterinarian_id))
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'title' => "{$a->pet->name} · {$a->service->name}",
                // Hora local de la clínica, sin zona horaria (el calendario usa timeZone: 'UTC' = "tal cual").
                'start' => $a->starts_at->format('Y-m-d\\TH:i:s'),
                'end' => $a->ends_at->format('Y-m-d\\TH:i:s'),
                'url' => route('appointments.show', $a),
                'backgroundColor' => $a->status === Appointment::STATUS_DONE ? '#9ca3af' : $a->veterinarian->color,
                'borderColor' => $a->veterinarian->color,
                'extendedProps' => [
                    'veterinarian' => $a->veterinarian->name,
                    'status' => $a->status_label,
                ],
            ]);

        return response()->json($events);
    }

    /** Horarios disponibles (usado por el formulario con AJAX). */
    public function slots(Request $request, AppointmentScheduler $scheduler): JsonResponse
    {
        $data = $request->validate([
            'veterinarian_id' => ['required', 'integer', 'exists:veterinarians,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $slots = $scheduler->availableSlots(
            Veterinarian::findOrFail($data['veterinarian_id']),
            Carbon::parse($data['date']),
            Service::findOrFail($data['service_id']),
            $data['ignore'] ?? null,
        );

        return response()->json(['slots' => $slots]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Appointment::class);

        return view('appointments.create', $this->formData($request) + [
            'appointment' => new Appointment([
                'pet_id' => $request->integer('pet_id') ?: null,
                'veterinarian_id' => $request->integer('veterinarian_id') ?: null,
            ]),
            'selectedDate' => $request->input('date', today()->toDateString()),
        ]);
    }

    public function store(AppointmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Appointment::class);

        $service = Service::findOrFail($request->integer('service_id'));
        $start = $request->startsAt();

        $appointment = Appointment::create([
            'pet_id' => $request->integer('pet_id'),
            'veterinarian_id' => $request->integer('veterinarian_id'),
            'service_id' => $service->id,
            'created_by' => $request->user()->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
            // Las citas que reserva el personal quedan confirmadas; las del cliente, pendientes.
            'status' => $request->user()->isStaff() ? Appointment::STATUS_CONFIRMED : Appointment::STATUS_PENDING,
            'reason' => $request->reason,
            'notes' => $request->notes,
            'price' => $service->price,
        ]);

        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Cita reservada para el '.$start->translatedFormat('l d \d\e F \a \l\a\s H:i').'.');
    }

    public function show(Appointment $appointment): View
    {
        Gate::authorize('view', $appointment);

        $appointment->load(['pet.client', 'veterinarian.user', 'service', 'creator']);

        return view('appointments.show', [
            'appointment' => $appointment,
            'statuses' => Appointment::STATUSES,
        ]);
    }

    public function edit(Request $request, Appointment $appointment): View
    {
        Gate::authorize('update', $appointment);

        return view('appointments.edit', $this->formData($request) + [
            'appointment' => $appointment,
            'selectedDate' => $appointment->starts_at->toDateString(),
        ]);
    }

    public function update(AppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $service = Service::findOrFail($request->integer('service_id'));
        $start = $request->startsAt();

        $appointment->update([
            'pet_id' => $request->integer('pet_id'),
            'veterinarian_id' => $request->integer('veterinarian_id'),
            'service_id' => $service->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
            'reason' => $request->reason,
            'notes' => $request->notes,
            'price' => $service->price,
        ]);

        return redirect()->route('appointments.show', $appointment)->with('success', 'Cita actualizada.');
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Appointment::STATUSES))],
            'cancellation_reason' => ['nullable', 'required_if:status,'.Appointment::STATUS_CANCELLED, 'string', 'max:255'],
        ]);

        Gate::authorize('changeStatus', [$appointment, $data['status']]);

        $appointment->update([
            'status' => $data['status'],
            'cancellation_reason' => $data['status'] === Appointment::STATUS_CANCELLED ? $data['cancellation_reason'] : null,
        ]);

        return back()->with('success', 'Estado de la cita: '.Appointment::STATUSES[$data['status']].'.');
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);

        $appointment->delete();

        return redirect()->route('appointments.index')->with('success', 'Cita eliminada.');
    }

    private function formData(Request $request): array
    {
        return [
            'pets' => Pet::visibleTo($request->user())->with('client')->where('deceased', false)->orderBy('name')->get(),
            'veterinarians' => Veterinarian::with('user')->where('active', true)->get(),
            'services' => Service::active()->orderBy('name')->get(),
        ];
    }
}
