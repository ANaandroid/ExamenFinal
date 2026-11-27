<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class MedicalRecordTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, mixed> */
    private function consultationData(array $overrides = []): array
    {
        return [
            'reason' => 'Vómitos',
            'symptoms' => 'Decaimiento desde ayer',
            'anamnesis' => 'Comió basura en el parque',
            'physical_exam' => 'Abdomen sensible a la palpación',
            'diagnosis' => 'Gastritis',
            'treatment' => 'Dieta blanda 3 días',
            'weight' => '12.40',
            'temperature' => '39.1',
            'heart_rate' => '110',
            'next_visit_date' => today()->addWeek()->toDateString(),
            ...$overrides,
        ];
    }

    public function test_assigned_veterinarian_records_consultation_and_completes_appointment(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        $this->actingAs($vet->user)
            ->get(route('medical-records.create', $appointment))
            ->assertOk();

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $appointment), $this->consultationData())
            ->assertRedirect();

        $record = MedicalRecord::sole();
        $this->assertTrue($record->appointment->is($appointment));
        $this->assertTrue($record->veterinarian->is($vet));
        $this->assertSame('Gastritis', $record->diagnosis);
        $this->assertSame('Comió basura en el parque', $record->anamnesis);
        $this->assertSame('Abdomen sensible a la palpación', $record->physical_exam);
        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);
        $this->assertSame('12.40', $appointment->pet->fresh()->weight);
    }

    public function test_admin_can_record_consultation_for_any_appointment(): void
    {
        $appointment = Appointment::factory()->create();

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->post(route('medical-records.store', $appointment), $this->consultationData())
            ->assertRedirect();

        $this->assertSame(1, MedicalRecord::count());
    }

    public function test_other_staff_cannot_record_consultation(): void
    {
        $appointment = Appointment::factory()->create();

        foreach ([$this->veterinarian()->user, $this->userWithRole(UserRole::Receptionist), $this->clientUser()] as $user) {
            $this->actingAs($user)
                ->post(route('medical-records.store', $appointment), $this->consultationData())
                ->assertForbidden();
        }

        $this->assertSame(0, MedicalRecord::count());
        $this->assertSame(AppointmentStatus::Pending, $appointment->fresh()->status);
    }

    public function test_consultation_cannot_be_recorded_twice_or_for_closed_appointments(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();
        $cancelled = Appointment::factory()->for($vet)->status(AppointmentStatus::Cancelled)->create();

        $this->actingAs($vet->user)->post(route('medical-records.store', $appointment), $this->consultationData());

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $appointment), $this->consultationData())
            ->assertForbidden();

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $cancelled), $this->consultationData())
            ->assertForbidden();

        $this->assertSame(1, MedicalRecord::count());
    }

    public function test_vital_signs_are_validated(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $appointment), $this->consultationData([
                'reason' => '',
                'temperature' => '52',
                'next_visit_date' => today()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['reason', 'temperature', 'next_visit_date']);

        $this->assertSame(0, MedicalRecord::count());
    }

    public function test_client_only_reads_records_of_own_pets(): void
    {
        $client = $this->clientUser();
        $own = MedicalRecord::factory()->for($this->petOf($client))->create();
        $other = MedicalRecord::factory()->create();

        $this->actingAs($client)->get(route('medical-records.show', $own))->assertOk()->assertSee($own->reason);
        $this->actingAs($client)->get(route('medical-records.show', $other))->assertForbidden();
        $this->actingAs($client)->get(route('medical-records.edit', $own))->assertForbidden();
        $this->actingAs($client)->put(route('medical-records.update', $own), $this->consultationData())->assertForbidden();
    }

    public function test_only_author_or_admin_can_edit_a_record(): void
    {
        $author = $this->veterinarian();
        $record = MedicalRecord::factory()->for($author)->create();

        $this->actingAs($this->veterinarian()->user)
            ->put(route('medical-records.update', $record), $this->consultationData())
            ->assertForbidden();

        $this->actingAs($author->user)
            ->put(route('medical-records.update', $record), $this->consultationData(['diagnosis' => 'Corregido']))
            ->assertRedirect(route('medical-records.show', $record));

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('medical-records.edit', $record))
            ->assertOk();

        $this->assertSame('Corregido', $record->fresh()->diagnosis);
    }

    public function test_record_is_shown_in_soap_sections(): void
    {
        $record = MedicalRecord::factory()->create([
            'anamnesis' => 'Rasca la oreja',
            'physical_exam' => 'Conducto auditivo enrojecido',
            'diagnosis' => 'Otitis',
        ]);

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('medical-records.show', $record))
            ->assertOk()
            ->assertSeeInOrder(['Subjetivo', 'Rasca la oreja', 'Objetivo', 'Conducto auditivo enrojecido', 'Evaluación', 'Otitis', 'Plan']);

        $this->actingAs($this->veterinarian()->user)
            ->get(route('medical-records.create', Appointment::factory()->create()))
            ->assertForbidden(); // no asignado

        $vet = $this->veterinarian();
        $this->actingAs($vet->user)
            ->get(route('medical-records.create', Appointment::factory()->for($vet)->create()))
            ->assertOk()
            ->assertSeeInOrder(['Subjetivo', 'Anamnesis', 'Objetivo', 'Examen físico', 'Evaluación', 'Plan', 'Receta']);
    }

    public function test_appointment_page_offers_consultation_form_to_assigned_vet_only(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        $this->actingAs($vet->user)
            ->get(route('appointments.show', $appointment))
            ->assertOk()
            ->assertSee('Registrar consulta')
            ->assertDontSee('Marcar como atendida');

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('appointments.show', $appointment))
            ->assertOk()
            ->assertDontSee('Registrar consulta');
    }
}
