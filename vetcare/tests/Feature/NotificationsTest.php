<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Service;
use App\Models\Vaccination;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentReminder;
use App\Notifications\AppointmentRescheduled;
use App\Notifications\VaccinationDueReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo('2030-01-06 10:00'); // domingo
    }

    public function test_owner_is_notified_when_appointment_is_booked(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))->post(route('appointments.store'), [
            'pet_id' => $pet->id,
            'veterinarian_id' => $vet->id,
            'service_id' => Service::factory()->create()->id,
            'date' => '2030-01-07',
            'time' => '10:00',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($pet->client, AppointmentBooked::class, function (AppointmentBooked $n, array $channels) use ($pet) {
            $mail = $n->toMail($pet->client);

            return $channels === ['mail'] && str_contains($mail->subject, 'Cita reservada');
        });
    }

    public function test_owner_is_notified_when_appointment_is_cancelled_or_rescheduled(): void
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create([
            'starts_at' => '2030-01-07 10:00', 'ends_at' => '2030-01-07 10:30', 'reminder_sent_at' => now(),
        ]);
        $receptionist = $this->userWithRole(UserRole::Receptionist);

        $this->actingAs($receptionist)->put(route('appointments.update', $appointment), [
            'pet_id' => $appointment->pet_id,
            'veterinarian_id' => $vet->id,
            'service_id' => $appointment->service_id,
            'date' => '2030-01-08',
            'time' => '11:00',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($appointment->pet->client, AppointmentRescheduled::class);
        $this->assertNull($appointment->fresh()->reminder_sent_at); // se recordará la nueva fecha

        $this->actingAs($receptionist)->patch(route('appointments.status', $appointment), [
            'status' => AppointmentStatus::Cancelled->value,
            'cancellation_reason' => 'Enfermedad del veterinario',
        ]);

        Notification::assertSentTo($appointment->pet->client, AppointmentCancelled::class);
    }

    public function test_client_without_email_receives_nothing(): void
    {
        $client = Client::factory()->create(['email' => null]);

        $this->assertSame([], (new AppointmentReminder(Appointment::factory()->create()))->via($client));
    }

    public function test_appointment_reminders_are_sent_once_for_the_next_24_hours(): void
    {
        $soon = Appointment::factory()->create(['starts_at' => '2030-01-07 09:00', 'ends_at' => '2030-01-07 09:30']);
        $later = Appointment::factory()->create(['starts_at' => '2030-01-08 12:00', 'ends_at' => '2030-01-08 12:30']);
        $cancelled = Appointment::factory()->status(AppointmentStatus::Cancelled)->create(['starts_at' => '2030-01-07 11:00', 'ends_at' => '2030-01-07 11:30']);

        $this->artisan('vetcare:send-appointment-reminders')->assertSuccessful();
        $this->artisan('vetcare:send-appointment-reminders')->assertSuccessful(); // segunda corrida: no repite

        Notification::assertSentToTimes($soon->pet->client, AppointmentReminder::class, 1);
        Notification::assertNotSentTo($later->pet->client, AppointmentReminder::class);
        Notification::assertNotSentTo($cancelled->pet->client, AppointmentReminder::class);
        $this->assertNotNull($soon->fresh()->reminder_sent_at);
    }

    public function test_vaccination_reminders_are_sent_once_and_skip_superseded_or_deceased(): void
    {
        $due = Vaccination::factory()->create(['next_dose_at' => '2030-01-10']);
        $superseded = Vaccination::factory()->create(['next_dose_at' => '2030-01-10', 'superseded_at' => now()]);
        $deceased = Vaccination::factory()->for(Pet::factory()->state(['deceased' => true]))->create(['next_dose_at' => '2030-01-10']);
        $farAway = Vaccination::factory()->create(['next_dose_at' => '2030-03-01']);

        $this->artisan('vetcare:send-vaccination-reminders')->assertSuccessful();
        $this->artisan('vetcare:send-vaccination-reminders')->assertSuccessful();

        Notification::assertSentToTimes($due->pet->client, VaccinationDueReminder::class, 1);
        foreach ([$superseded, $deceased, $farAway] as $vaccination) {
            Notification::assertNotSentTo($vaccination->pet->client, VaccinationDueReminder::class);
        }
    }

    public function test_every_email_renders_in_spanish_with_clinic_name(): void
    {
        config(['vetcare.clinic.name' => 'Clínica Patitas']);
        $appointment = Appointment::factory()->status(AppointmentStatus::Cancelled)->create(['cancellation_reason' => 'Lluvia']);
        $vaccination = Vaccination::factory()->create(['next_dose_at' => '2030-01-10']);
        $client = $appointment->pet->client;

        foreach ([
            new AppointmentBooked($appointment),
            new AppointmentRescheduled($appointment, now()),
            new AppointmentCancelled($appointment),
            new AppointmentReminder($appointment),
            new VaccinationDueReminder($vaccination),
        ] as $notification) {
            $html = (string) $notification->toMail($client)->render();

            $this->assertStringContainsString('Clínica Patitas', $html);
            $this->assertStringContainsString("Hola, {$client->first_name}", $html);
        }
    }

    public function test_reminder_commands_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('vetcare:send-appointment-reminders')
            ->expectsOutputToContain('vetcare:send-vaccination-reminders')
            ->assertSuccessful();
    }
}
