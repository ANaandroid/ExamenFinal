<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\Veterinarian;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionist;
    private Veterinarian $vet;
    private Service $service;
    private Pet $pet;
    private string $monday;

    protected function setUp(): void
    {
        parent::setUp();

        // Domingo a las 10:00 -> el lunes siguiente siempre es futuro.
        $this->travelTo(Carbon::parse('2030-01-06 10:00'));
        $this->monday = '2030-01-07';

        $this->receptionist = User::factory()->create()->assignRole(User::ROLE_RECEPTION);
        $this->vet = Veterinarian::factory()->withFullSchedule()->create(); // L-S 09:00-18:00
        $this->service = Service::factory()->create(['duration_minutes' => 60]);
        $this->pet = Pet::factory()->create();
    }

    private function book(User $user, array $overrides = [])
    {
        return $this->actingAs($user)->post(route('appointments.store'), array_merge([
            'pet_id' => $this->pet->id,
            'veterinarian_id' => $this->vet->id,
            'service_id' => $this->service->id,
            'date' => $this->monday,
            'time' => '10:00',
            'reason' => 'Control',
        ], $overrides));
    }

    public function test_receptionist_can_book_a_confirmed_appointment(): void
    {
        $this->book($this->receptionist)->assertSessionHasNoErrors()->assertRedirect();

        $appointment = Appointment::sole();
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->status);
        $this->assertSame('2030-01-07 11:00', $appointment->ends_at->format('Y-m-d H:i'));
        $this->assertEquals($this->service->price, $appointment->price);
    }

    public function test_cannot_double_book_the_same_veterinarian(): void
    {
        $this->book($this->receptionist);

        // 10:30 se cruza con la cita de 10:00 a 11:00
        $this->book($this->receptionist, ['pet_id' => Pet::factory()->create()->id, 'time' => '10:30'])
            ->assertSessionHasErrors('time');

        $this->assertSame(1, Appointment::count());
    }

    public function test_cancelled_appointments_free_the_slot(): void
    {
        $this->book($this->receptionist);
        Appointment::sole()->update(['status' => Appointment::STATUS_CANCELLED]);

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

    public function test_available_slots_exclude_busy_times(): void
    {
        $this->book($this->receptionist);

        $slots = $this->actingAs($this->receptionist)
            ->getJson(route('appointments.slots', [
                'veterinarian_id' => $this->vet->id,
                'service_id' => $this->service->id,
                'date' => $this->monday,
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

    public function test_client_books_pending_appointment_only_for_own_pets(): void
    {
        $user = User::factory()->create()->assignRole(User::ROLE_CLIENT);
        $client = Client::factory()->create(['user_id' => $user->id]);
        $ownPet = Pet::factory()->for($client)->create();

        $this->book($user, ['pet_id' => $ownPet->id])->assertSessionHasNoErrors();
        $this->assertSame(Appointment::STATUS_PENDING, Appointment::sole()->status);

        // Mascota de otro cliente
        $this->book($user, ['time' => '14:00'])->assertSessionHasErrors('pet_id');
    }

    public function test_client_cannot_see_other_clients_appointments(): void
    {
        $this->book($this->receptionist);
        $appointment = Appointment::sole();

        $stranger = User::factory()->create()->assignRole(User::ROLE_CLIENT);
        Client::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($stranger)->get(route('appointments.show', $appointment))->assertForbidden();
        $this->actingAs($stranger)->get(route('clients.index'))->assertForbidden();
    }

    public function test_client_can_cancel_own_appointment(): void
    {
        $user = User::factory()->create()->assignRole(User::ROLE_CLIENT);
        $client = Client::factory()->create(['user_id' => $user->id]);
        $this->pet->update(['client_id' => $client->id]);

        $this->book($user);
        $appointment = Appointment::sole();

        $this->actingAs($user)
            ->patch(route('appointments.status', $appointment), ['status' => 'atendida'])
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('appointments.status', $appointment), ['status' => 'cancelada', 'cancellation_reason' => 'Viaje'])
            ->assertRedirect();

        $this->assertSame(Appointment::STATUS_CANCELLED, $appointment->fresh()->status);
    }

    public function test_main_pages_render_for_staff(): void
    {
        $this->book($this->receptionist);
        $appointment = Appointment::sole();

        $this->actingAs($this->receptionist);
        foreach ([
            route('dashboard'),
            route('appointments.index'),
            route('appointments.calendar'),
            route('appointments.create'),
            route('appointments.show', $appointment),
            route('appointments.edit', $appointment),
            route('clients.index'),
            route('clients.create'),
            route('clients.show', $this->pet->client),
            route('pets.index'),
            route('pets.create'),
            route('pets.show', $this->pet),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->getJson(route('appointments.events', ['start' => '2030-01-06', 'end' => '2030-01-13']))
            ->assertOk()
            ->assertJsonCount(1);
    }
}
