<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicalRecordRequest;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Services\MedicalRecordAttachmentService;
use App\Services\MedicalRecordService;
use App\Services\Messaging\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class MedicalRecordController extends Controller
{
    public function __construct(
        private readonly MedicalRecordService $records,
        private readonly MedicalRecordAttachmentService $attachments,
    ) {}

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

        try {
            $this->attachments->store($record, $request->attachments(), $request->user());
        } catch (Throwable $e) {
            report($e);

            // La consulta ya está guardada: no se pierde el trabajo del veterinario.
            return to_route('medical-records.show', $record)
                ->with('error', 'La consulta se guardó, pero no se pudieron subir los archivos. Agrégalos desde aquí.');
        }

        return to_route('medical-records.show', $record)->with('success', 'Consulta registrada y cita marcada como atendida.');
    }

    public function show(MedicalRecord $medicalRecord): View
    {
        Gate::authorize('view', $medicalRecord);

        $medicalRecord->load(['pet.client', 'veterinarian.user', 'appointment.service', 'prescription.items', 'attachments']);

        return view('medical-records.show', [
            'record' => $medicalRecord,
            'prescriptionWhatsappUrl' => $medicalRecord->prescription && request()->user()->isStaff()
                ? app(WhatsAppLinkBuilder::class)->prescription($medicalRecord->prescription)
                : null,
        ]);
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
        $this->attachments->store($medicalRecord, $request->attachments(), $request->user());

        return to_route('medical-records.show', $medicalRecord)->with('success', 'Consulta actualizada.');
    }

    public function destroy(MedicalRecord $medicalRecord): RedirectResponse
    {
        Gate::authorize('delete', $medicalRecord);

        $petId = $medicalRecord->pet_id;
        $medicalRecord->delete(); // borra también los adjuntos y sus archivos

        return to_route('pets.show', $petId)->with('success', 'Consulta eliminada.');
    }
}
