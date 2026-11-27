<?php

namespace Tests\Feature\Appointments;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AppointmentStatusTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_client_can_only_cancel_own_upcoming_appointment_with_a_reason(): void
    {
        $client = $this->clientUser();
        $appointment = Appointment::factory()->for($this->petOf($client))->create();

        $this->actingAs($client)
            ->patch(route('appointments.status', $appointment), ['status' => AppointmentStatus::Completed->value])
            ->assertForbidden();

        $this->actingAs($client)
            ->patch(route('appointments.status', $appointment), ['status' => AppointmentStatus::Cancelled->value])
            ->assertSessionHasErrors('cancellation_reason');

        $this->actingAs($client)
            ->patch(route('appointments.status', $appointment), [
                'status' => AppointmentStatus::Cancelled->value,
                'cancellation_reason' => 'Viaje',
            ])
            ->assertRedirect();

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->status);
        $this->assertSame('Viaje', $appointment->cancellation_reason);
    }

    public function test_veterinarian_can_only_update_own_appointments(): void
    {
        $vet = $this->veterinarian();
        $own = Appointment::factory()->for($vet)->create();
        $other = Appointment::factory()->create();

        $this->actingAs($vet->user)
            ->patch(route('appointments.status', $own), ['status' => AppointmentStatus::Completed->value])
            ->assertRedirect();

        $this->actingAs($vet->user)
            ->patch(route('appointments.status', $other), ['status' => AppointmentStatus::Completed->value])
            ->assertForbidden();
    }

    public function test_closed_appointment_cannot_be_reopened(): void
    {
        // Reabrir una cita cancelada saltaría la validación de horario (citas cruzadas).
        $appointment = Appointment::factory()->status(AppointmentStatus::Cancelled)->create();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->patch(route('appointments.status', $appointment), ['status' => AppointmentStatus::Confirmed->value])
            ->assertForbidden();

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_client_cannot_see_other_clients_appointments(): void
    {
        $appointment = Appointment::factory()->create();

        $this->actingAs($this->clientUser())
            ->get(route('appointments.show', $appointment))
            ->assertForbidden();
    }

    public function test_only_admin_can_delete_appointments(): void
    {
        $appointment = Appointment::factory()->create();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->delete(route('appointments.destroy', $appointment))
            ->assertForbidden();

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->delete(route('appointments.destroy', $appointment))
            ->assertRedirect(route('appointments.index'));

        $this->assertModelMissing($appointment);
    }

    public function test_calendar_events_are_limited_to_the_requested_range(): void
    {
        $this->travelTo('2030-01-06 10:00');
        Appointment::factory()->create(['starts_at' => '2030-01-08 10:00', 'ends_at' => '2030-01-08 10:30']);
        Appointment::factory()->create(['starts_at' => '2030-02-08 10:00', 'ends_at' => '2030-02-08 10:30']);
        Appointment::factory()->status(AppointmentStatus::Cancelled)
            ->create(['starts_at' => '2030-01-09 10:00', 'ends_at' => '2030-01-09 10:30']);

        $events = $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->getJson(route('appointments.events', ['start' => '2030-01-06', 'end' => '2030-01-13']))
            ->assertOk()
            ->json();

        // FullCalendar necesita una lista simple (sin envolver en "data").
        $this->assertTrue(array_is_list($events));
        $this->assertCount(1, $events);
        $this->assertSame('2030-01-08T10:00:00', $events[0]['start']);
    }
}
