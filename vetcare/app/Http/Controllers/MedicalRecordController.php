<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicalRecordRequest;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Services\MedicalRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MedicalRecordController extends Controller
{
    public function __construct(private readonly MedicalRecordService $records) {}

    public function create(Appointment $appointment): View
    {
        Gate::authorize('create', [MedicalRecord::class, $appointment]);

        $appointment->load(['pet.client', 'service', 'veterinarian.user']);

        return view('medical-records.create', [
            'appointment' => $appointment,
            'record' => new MedicalRecord(['reason' => $appointment->reason, 'weight' => $appointment->pet->weight]),
        ]);
    }

    public function store(MedicalRecordRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('create', [MedicalRecord::class, $appointment]);

        $record = $this->records->recordConsultation($appointment, $request->consultationAttributes(), $request->prescription());

        return to_route('medical-records.show', $record)->with('success', 'Consulta registrada y cita marcada como atendida.');
    }

    public function show(MedicalRecord $medicalRecord): View
    {
        Gate::authorize('view', $medicalRecord);

        $medicalRecord->load(['pet.client', 'veterinarian.user', 'appointment.service', 'prescription.items']);

        return view('medical-records.show', ['record' => $medicalRecord]);
    }

    public function edit(MedicalRecord $medicalRecord): View
    {
        Gate::authorize('update', $medicalRecord);

        $medicalRecord->load(['pet.client', 'veterinarian.user', 'prescription.items']);

        return view('medical-records.edit', ['record' => $medicalRecord]);
    }

    public function update(MedicalRecordRequest $request, MedicalRecord $medicalRecord): RedirectResponse
    {
        Gate::authorize('update', $medicalRecord);

        $this->records->update($medicalRecord, $request->consultationAttributes(), $request->prescription());

        return to_route('medical-records.show', $medicalRecord)->with('success', 'Consulta actualizada.');
    }
}
