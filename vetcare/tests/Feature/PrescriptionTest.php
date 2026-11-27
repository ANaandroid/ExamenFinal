<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PrescriptionTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, mixed> */
    private function consultationWithPrescription(array $items, ?string $instructions = 'Reposo'): array
    {
        return [
            'reason' => 'Otitis',
            'diagnosis' => 'Otitis externa',
            'prescription_instructions' => $instructions,
            'items' => $items,
        ];
    }

    private function item(string $medication): array
    {
        return ['medication' => $medication, 'dose' => '1 gota', 'frequency' => 'cada 12 h', 'duration' => '7 días', 'notes' => ''];
    }

    public function test_veterinarian_adds_prescription_when_recording_consultation(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $appointment), $this->consultationWithPrescription([
                $this->item('Otomax'),
                ['medication' => '', 'dose' => '', 'frequency' => '', 'duration' => '', 'notes' => ''], // fila vacía: se ignora
                $this->item('Meloxicam'),
            ]))
            ->assertRedirect();

        $prescription = Prescription::sole();
        $this->assertSame('Reposo', $prescription->instructions);
        $this->assertSame(['Otomax', 'Meloxicam'], $prescription->items->pluck('medication')->all());
    }

    public function test_incomplete_medication_rows_are_rejected(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $appointment), $this->consultationWithPrescription([
                ['medication' => 'Otomax', 'dose' => '', 'frequency' => 'cada 12 h', 'duration' => '7 días'],
            ]))
            ->assertSessionHasErrors('items.0.dose');

        $this->assertSame(0, MedicalRecord::count());
    }

    public function test_editing_the_consultation_replaces_or_removes_the_prescription(): void
    {
        $vet = $this->veterinarian();
        $record = MedicalRecord::factory()->for($vet)->create();
        Prescription::factory()->withItems(3)->for($record)->create();

        $this->actingAs($vet->user)
            ->put(route('medical-records.update', $record), $this->consultationWithPrescription([$this->item('Amoxicilina')]))
            ->assertRedirect();

        $this->assertSame(['Amoxicilina'], $record->fresh()->prescription->items->pluck('medication')->all());

        $this->actingAs($vet->user)
            ->put(route('medical-records.update', $record), $this->consultationWithPrescription([], null))
            ->assertRedirect();

        $this->assertSame(0, Prescription::count());
    }

    public function test_staff_and_owner_download_the_pdf(): void
    {
        $owner = $this->clientUser();
        $record = MedicalRecord::factory()->for($this->petOf($owner))->create();
        $prescription = Prescription::factory()->withItems()->for($record)->create();

        foreach ([$owner, $this->userWithRole(UserRole::Receptionist)] as $user) {
            $response = $this->actingAs($user)->get(route('prescriptions.pdf', $prescription));

            $response->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }

        $this->actingAs($owner)
            ->get(route('medical-records.show', $record))
            ->assertSee('Medicamento 1')
            ->assertSee('Descargar PDF');
    }

    public function test_pdf_template_uses_soap_sections_and_clinic_data(): void
    {
        config(['vetcare.clinic.name' => 'Clínica Patitas', 'vetcare.clinic.tax_id' => '20123456789']);
        $record = MedicalRecord::factory()->create(['physical_exam' => 'Mucosas rosadas', 'diagnosis' => 'Dermatitis']);
        $record->veterinarian->update(['license_number' => '4321']);
        $prescription = Prescription::factory()->withItems(1)->for($record)->create();
        $prescription->load(['items', 'medicalRecord.pet.client', 'medicalRecord.veterinarian.user']);

        $html = view('prescriptions.pdf', [
            'prescription' => $prescription,
            'record' => $prescription->medicalRecord,
            'clinic' => config('vetcare.clinic'),
        ])->render();

        foreach (['Clínica Patitas', 'RUC 20123456789', 'Mucosas rosadas', 'Dermatitis', 'Medicamento 1', 'C.M.V.P. 4321'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_other_clients_cannot_download_the_pdf(): void
    {
        $prescription = Prescription::factory()->for(MedicalRecord::factory())->create();

        $this->actingAs($this->clientUser())
            ->get(route('prescriptions.pdf', $prescription))
            ->assertForbidden();
    }
}
