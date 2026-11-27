<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Veterinarian;
use App\Services\WaitingRoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WaitingRoomController extends Controller
{
    public function __construct(private readonly WaitingRoomService $waitingRoom) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewWaitingRoom', Appointment::class);

        return view('waiting-room.index', [
            ...$this->boardData($request),
            'veterinarians' => Veterinarian::query()->active()->with('user')->get(),
        ]);
    }

    /** Solo el tablero (HTML parcial) para la actualización automática. */
    public function board(Request $request): View
    {
        Gate::authorize('viewWaitingRoom', Appointment::class);

        return view('waiting-room._board', $this->boardData($request));
    }

    public function checkIn(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('checkIn', $appointment);

        $this->waitingRoom->checkIn($appointment);

        return back()->with('success', "Llegó {$appointment->pet->name}.");
    }

    public function startConsultation(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('startConsultation', $appointment);

        $this->waitingRoom->startConsultation($appointment);

        return back()->with('success', "Consulta de {$appointment->pet->name} iniciada.");
    }

    /** @return array<string, mixed> */
    private function boardData(Request $request): array
    {
        // El veterinario ve por defecto sus pacientes ("0" = todos).
        $vetId = (int) $request->input('veterinarian_id', $request->user()->veterinarian?->id);

        return [
            'columns' => $this->waitingRoom->board($vetId ? Veterinarian::find($vetId) : null),
            'vetFilter' => $vetId,
        ];
    }
}
