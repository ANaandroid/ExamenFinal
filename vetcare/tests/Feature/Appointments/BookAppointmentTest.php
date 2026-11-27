<?php

namespace Tests\Feature\Appointments;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\Veterinarian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookAppointmentTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** Lunes siguiente a la fecha "actual" fijada en setUp(). */
    private const MONDAY = '2030-01-07';

    private User $receptionist;

    private Veterinarian $vet;

    private Service $service;

    private Pet $pet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-01-06 10:00'); // domingo

        $this->receptionist = $this->userWithRole(UserRole::Receptionist);
        $this->vet = $this->veterinarian();
        $this->service = Service::factory()->create(['duration_minutes' => 60]);
        $this->pet = Pet::factory()->create();
    }

    /** @param  array<string, mixed>  $overrides */
    private function book(User $user, array $overrides = []): TestResponse
    {
        return $this->actingAs($user)->post(route('appointments.store'), [
            'pet_id' => $this->pet->id,
            'veterinarian_id' => $this->vet->id,
            'service_id' => $this->service->id,
            'date' => self::MONDAY,
            'time' => '10:00',
            'reason' => 'Control',
            ...$overrides,
        ]);
    }

    public function test_receptionist_books_a_confirmed_appointment_with_frozen_price(): void
    {
        $this->book($this->receptionist)->assertSessionHasNoErrors()->assertRedirect();

        $appointment = Appointment::sole();
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertSame('2030-01-07 11:00', $appointment->ends_at->format('Y-m-d H:i'));
        $this->assertSame($this->receptionist->id, $appointment->created_by);

        // Si luego cambia el precio del servicio, la cita conserva el de la reserva.
        $originalPrice = $appointment->price;
        $this->service->update(['price' => 999]);
        $this->assertEquals($originalPrice, $appointment->fresh()->price);
    }

    public function test_veterinarian_cannot_be_double_booked(): void
    {
        $this->book($this->receptionist);

        // 10:30 se cruza con la cita de 10:00 a 11:00
        $this->book($this->receptionist, ['pet_id' => Pet::factory()->create()->id, 'time' => '10:30'])
            ->assertSessionHasErrors('time');

        $this->assertSame(1, Appointment::count());
    }

    public function test_pet_cannot_have_two_appointments_at_the_same_time(): void
    {
        $this->book($this->receptionist);

        $otherVet = $this->veterinarian();
        $this->book($this->receptionist, ['veterinarian_id' => $otherVet->id])
            ->assertSessionHasErrors('time');
    }

    public function test_cancelled_appointment_frees_the_slot(): void
    {
        $this->book($this->receptionist);
        Appointment::sole()->update(['status' => AppointmentStatus::Cancelled]);

        $this->book($this->receptionist, ['pet_id' => Pet::factory()->create()->id])
            ->assertSessionHasNoErrors();
    }

    public function test_cannot_book_outside_working_hours(): void
    {
        $this->book($this->receptionist, ['time' => '17:30'])->assertSessionHasErrors('time'); // terminaría 18:30
        $this->book($this->receptionist, ['date' => '2030-01-13'])->assertSessionHasErrors('time'); // domingo

        $this->assertSame(0, Appointment::count());
    }

    public function test_cannot_book_in_the_past(): void
    {
        $this->book($this->receptionist, ['date' => '2029-12-31'])->assertSessionHasErrors('time');
    }

    public function test_cannot_book_an_inactive_service(): void
    {
        $this->service->update(['active' => false]);

        $this->book($this->receptionist)->assertSessionHasErrors('service_id');
    }

    public function test_client_books_pending_appointment_only_for_own_pets(): void
    {
        $client = $this->clientUser();
        $ownPet = $this->petOf($client);

        $this->book($client, ['pet_id' => $ownPet->id])->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Pending, Appointment::sole()->status);

        // Mascota de otro dueño
        $this->book($client, ['time' => '14:00'])->assertSessionHasErrors('pet_id');
    }

    public function test_rescheduling_ignores_the_appointment_itself(): void
    {
        $this->book($this->receptionist);
        $appointment = Appointment::sole();

        // Mover 30 minutos se cruza consigo misma, pero eso está permitido.
        $this->actingAs($this->receptionist)->put(route('appointments.update', $appointment), [
            'pet_id' => $this->pet->id,
            'veterinarian_id' => $this->vet->id,
            'service_id' => $this->service->id,
            'date' => self::MONDAY,
            'time' => '10:30',
        ])->assertSessionHasNoErrors();

        $this->assertSame('10:30', $appointment->fresh()->starts_at->format('H:i'));
    }

    public function test_available_slots_exclude_busy_times(): void
    {
        $this->book($this->receptionist);

        $slots = $this->actingAs($this->receptionist)
            ->getJson(route('appointments.slots', [
                'veterinarian_id' => $this->vet->id,
                'service_id' => $this->service->id,
                'date' => self::MONDAY,
            ]))
            ->assertOk()
            ->json('slots');

        $this->assertContains('09:00', $slots);
        $this->assertNotContains('09:30', $slots); // 09:30-10:30 se cruza
        $this->assertNotContains('10:00', $slots);
        $this->assertNotContains('10:30', $slots);
        $this->assertContains('11:00', $slots);
        $this->assertSame('17:00', end($slots)); // último horario que termina a las 18:00
    }
}
