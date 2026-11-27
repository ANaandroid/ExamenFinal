<?php

namespace App\Services;

use App\Data\PrescriptionData;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Historia clínica: registrar la consulta de una cita y corregirla después.
 */
class MedicalRecordService
{
    public function __construct(private readonly AppointmentBookingService $booking) {}

    /**
     * Registra la consulta y marca la cita como atendida, todo o nada.
     *
     * @param  array<string, mixed>  $attributes  datos validados de la consulta
     *
     * @throws ValidationException si la cita ya tiene consulta o ya está cerrada
     */
    public function recordConsultation(Appointment $appointment, array $attributes, ?PrescriptionData $prescription = null): MedicalRecord
    {
        return DB::transaction(function () use ($appointment, $attributes, $prescription) {
            // Bloquea la cita para que un doble envío no cree dos consultas.
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($appointment->medicalRecord()->exists()) {
                throw ValidationException::withMessages(['reason' => 'Esta cita ya tiene una consulta registrada.']);
            }

            $record = $appointment->medicalRecord()->create([
                ...$attributes,
                'pet_id' => $appointment->pet_id,
                'veterinarian_id' => $appointment->veterinarian_id,
                'visit_date' => $appointment->starts_at,
            ]);

            $this->syncPetWeight($record);
            $this->syncPrescription($record, $prescription);
            $this->booking->changeStatus($appointment, AppointmentStatus::Completed);

            return $record;
        });
    }

    /** @param  array<string, mixed>  $attributes */
    public function update(MedicalRecord $record, array $attributes, ?PrescriptionData $prescription = null): MedicalRecord
    {
        return DB::transaction(function () use ($record, $attributes, $prescription) {
            $record->update($attributes);
            $this->syncPetWeight($record);
            $this->syncPrescription($record, $prescription);

            return $record;
        });
    }

    /**
     * Guarda la receta tal como viene del formulario: si queda vacía se
     * elimina; si no, se reemplazan sus medicamentos.
     */
    private function syncPrescription(MedicalRecord $record, ?PrescriptionData $data): void
    {
        if ($data === null || $data->isEmpty()) {
            $record->prescription()->delete();

            return;
        }

        $prescription = $record->prescription()->updateOrCreate([], ['instructions' => $data->instructions]);
        $prescription->items()->delete();
        $prescription->items()->createMany($data->items);
    }

    /** El peso medido en la consulta más reciente pasa a la ficha de la mascota. */
    private function syncPetWeight(MedicalRecord $record): void
    {
        if ($record->weight === null) {
            return;
        }

        $latest = MedicalRecord::query()
            ->where('pet_id', $record->pet_id)
            ->whereNotNull('weight')
            ->latest('visit_date')
            ->latest('id')
            ->first();

        if ($latest?->is($record)) {
            $record->pet()->update(['weight' => $record->weight]);
        }
    }
}
