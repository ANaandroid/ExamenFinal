<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Http\Requests\AppointmentRequest;
use App\Http\Requests\AvailableSlotsRequest;
use App\Http\Requests\CalendarEventsRequest;
use App\Http\Requests\UpdateAppointmentStatusRequest;
use App\Http\Resources\CalendarEventResource;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\Service;
use App\Models\Veterinarian;
use App\Services\AppointmentBookingService;
use App\Services\AppointmentScheduler;
use App\Services\Messaging\WhatsAppLinkBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentBookingService $booking) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        // Al veterinario se le muestran por defecto solo sus citas ("0" = todos).
        $vetFilter = $request->input('veterinarian_id', $user->veterinarian?->id);
        $showHistory = $request->boolean('history');

        $appointments = Appointment::query()
            ->visibleTo($user)
            ->with(['pet.client', 'veterinarian.user', 'service'])
            ->search($request->input('search'))
            ->forVeterinarian((int) $vetFilter ?: null)
            ->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->date('date')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->enum('status', AppointmentStatus::class)))
            ->when(! $request->filled('date') && ! $showHistory, fn ($q) => $q->where('starts_at', '>=', today()))
            ->orderBy('starts_at', $showHistory ? 'desc' : 'asc')
            ->paginate(config('vetcare.per_page.appointments'))
            ->withQueryString();

        return view('appointments.index', [
            'appointments' => $appointments,
            'veterinarians' => $this->veterinarians(),
            'vetFilter' => (int) $vetFilter,
        ]);
    }

    public function calendar(): View
    {
        Gate::authorize('viewCalendar', Appointment::class);

        return view('appointments.calendar', ['veterinarians' => $this->veterinarians()]);
    }

    /** Eventos para FullCalendar (espera una lista simple, sin la clave "data"). */
    public function events(CalendarEventsRequest $request): JsonResponse
    {
        $appointments = Appointment::query()
            ->visibleTo($request->user())
            ->with(['pet', 'service', 'veterinarian.user'])
            ->forVeterinarian($request->veterinarianId())
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->whereBetween('starts_at', [
                $request->start()->format('Y-m-d H:i:s'),
                $request->end()->format('Y-m-d H:i:s'),
            ])
            ->get();

        return response()->json(CalendarEventResource::collection($appointments)->resolve($request));
    }

    /** Horarios disponibles (los consulta el formulario de reserva). */
    public function slots(AvailableSlotsRequest $request, AppointmentScheduler $scheduler): JsonResponse
    {
        $slots = $scheduler->availableSlots(
            Veterinarian::findOrFail($request->integer('veterinarian_id')),
            CarbonImmutable::parse($request->string('date')),
            Service::findOrFail($request->integer('service_id')),
            $request->integer('ignore') ?: null,
        );

        return response()->json(['slots' => $slots]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Appointment::class);

        $appointment = new Appointment([
            'pet_id' => $request->integer('pet_id') ?: null,
            'veterinarian_id' => $request->integer('veterinarian_id') ?: null,
        ]);

        return view('appointments.create', $this->formData($request, $appointment, $request->input('date', today()->toDateString())));
    }

    public function store(AppointmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Appointment::class);

        $appointment = $this->booking->book($request->toData(), $request->user());

        return to_route('appointments.show', $appointment)
            ->with('success', 'Cita reservada para el '.$appointment->starts_at->translatedFormat('l d \d\e F \a \l\a\s H:i').'.');
    }

    public function show(Request $request, Appointment $appointment, WhatsAppLinkBuilder $whatsapp): View
    {
        Gate::authorize('view', $appointment);

        $appointment->load(['pet.client', 'veterinarian.user', 'service', 'creator', 'medicalRecord']);

        $canRecordConsultation = $request->user()->can('create', [MedicalRecord::class, $appointment]);

        // Estados a los que este usuario puede llevar la cita (botones de acción).
        // Quien registra la consulta marca la cita como atendida desde ese formulario.
        $transitions = collect(AppointmentStatus::cases())
            ->filter(fn (AppointmentStatus $status) => $request->user()->can('changeStatus', [$appointment, $status]))
            ->reject(fn (AppointmentStatus $status) => $canRecordConsultation && $status === AppointmentStatus::Completed)
            ->values();

        $whatsappUrl = $request->user()->isStaff() && $appointment->isUpcomingAndOpen()
            ? $whatsapp->appointmentReminder($appointment)
            : null;

        return view('appointments.show', compact('appointment', 'transitions', 'canRecordConsultation', 'whatsappUrl'));
    }

    public function edit(Request $request, Appointment $appointment): View
    {
        Gate::authorize('update', $appointment);

        return view('appointments.edit', $this->formData($request, $appointment, $appointment->starts_at->toDateString()));
    }

    public function update(AppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $this->booking->reschedule($appointment, $request->toData());

        return to_route('appointments.show', $appointment)->with('success', 'Cita actualizada.');
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment): RedirectResponse
    {
        $status = $request->status();

        Gate::authorize('changeStatus', [$appointment, $status]);

        $this->booking->changeStatus($appointment, $status, $request->input('cancellation_reason'));

        return back()->with('success', "Estado de la cita: {$status->label()}.");
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);

        $appointment->delete();

        return to_route('appointments.index')->with('success', 'Cita eliminada.');
    }

    /** @return array<string, mixed> */
    private function formData(Request $request, Appointment $appointment, string $selectedDate): array
    {
        return [
            'appointment' => $appointment,
            'selectedDate' => $selectedDate,
            'pets' => Pet::query()->visibleTo($request->user())->alive()->with('client')->orderBy('name')->get(),
            'veterinarians' => $this->veterinarians(),
            'services' => Service::query()->active()->orderBy('name')->get(),
        ];
    }

    /** @return Collection<int, Veterinarian> */
    private function veterinarians(): Collection
    {
        return Veterinarian::query()->active()->with('user')->get();
    }
}
