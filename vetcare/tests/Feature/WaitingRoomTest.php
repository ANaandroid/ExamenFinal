<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Enums\WaitingRoomColumn;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\User;
use App\Models\Veterinarian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class WaitingRoomTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $receptionist;

    private Veterinarian $vet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-03-20 09:00');
        $this->receptionist = $this->userWithRole(UserRole::Receptionist);
        $this->vet = $this->veterinarian();
    }

    private function today(string $time = '10:00', array $attributes = []): Appointment
    {
        return Appointment::factory()->for($this->vet)->create([
            'starts_at' => "2030-03-20 {$time}", 'ends_at' => "2030-03-20 {$time}", 'status' => AppointmentStatus::Confirmed, ...$attributes,
        ]);
    }

    public function test_board_groups_todays_appointments_by_column(): void
    {
        $expected = $this->today('10:00');
        $waiting = $this->today('10:30', ['checked_in_at' => now()]);
        $inConsultation = $this->today('11:00', ['checked_in_at' => now(), 'consultation_started_at' => now()]);
        $done = $this->today('08:00', ['status' => AppointmentStatus::Completed]);
        $this->today('12:00', ['status' => AppointmentStatus::Cancelled]);
        Appointment::factory()->for($this->vet)->create(['starts_at' => '2030-03-21 10:00', 'ends_at' => '2030-03-21 10:30']); // mañana

        $this->actingAs($this->receptionist)
            ->get(route('waiting-room.index'))
            ->assertOk()
            ->assertViewHas('columns', fn ($columns) => $columns->map(fn ($items) => $items->modelKeys())->all() === [
                WaitingRoomColumn::Expected->value => [$expected->id],
                WaitingRoomColumn::Waiting->value => [$waiting->id],
                WaitingRoomColumn::InConsultation->value => [$inConsultation->id],
                WaitingRoomColumn::Done->value => [$done->id],
            ]);
    }

    public function test_reception_checks_in_and_assigned_vet_starts_consultation(): void
    {
        $appointment = $this->today();

        // No se puede iniciar sin que el paciente haya llegado.
        $this->actingAs($this->vet->user)->post(route('waiting-room.start', $appointment))->assertForbidden();
        // El veterinario no marca llegadas.
        $this->actingAs($this->vet->user)->post(route('waiting-room.check-in', $appointment))->assertForbidden();

        $this->actingAs($this->receptionist)->post(route('waiting-room.check-in', $appointment))->assertRedirect();
        $this->assertSame(WaitingRoomColumn::Waiting, $appointment->fresh()->waitingRoomColumn());

        $this->actingAs($this->receptionist)->post(route('waiting-room.check-in', $appointment))->assertForbidden(); // ya llegó
        $this->actingAs($this->veterinarian()->user)->post(route('waiting-room.start', $appointment))->assertForbidden(); // otro vet

        $this->travel(15)->minutes();
        $this->actingAs($this->vet->user)->post(route('waiting-room.start', $appointment))->assertRedirect();

        $appointment->refresh();
        $this->assertSame(WaitingRoomColumn::InConsultation, $appointment->waitingRoomColumn());
        $this->assertSame(15, $appointment->waitingMinutes());
    }

    public function test_recording_the_consultation_moves_it_to_done(): void
    {
        $appointment = $this->today('10:00', ['checked_in_at' => now(), 'consultation_started_at' => now()]);

        $this->actingAs($this->vet->user)->post(route('medical-records.store', $appointment), ['reason' => 'Control'])->assertRedirect();

        $this->assertSame(WaitingRoomColumn::Done, $appointment->fresh()->waitingRoomColumn());
    }

    public function test_only_todays_open_appointments_can_be_checked_in(): void
    {
        $tomorrow = Appointment::factory()->for($this->vet)->create(['starts_at' => '2030-03-21 10:00', 'ends_at' => '2030-03-21 10:30']);
        $cancelled = $this->today('10:00', ['status' => AppointmentStatus::Cancelled]);

        $this->actingAs($this->receptionist)->post(route('waiting-room.check-in', $tomorrow))->assertForbidden();
        $this->actingAs($this->receptionist)->post(route('waiting-room.check-in', $cancelled))->assertForbidden();
    }

    public function test_board_partial_for_auto_refresh_and_wait_time(): void
    {
        $this->today('10:00', ['checked_in_at' => now()->subMinutes(25)]);

        $this->actingAs($this->receptionist)
            ->get(route('waiting-room.board'))
            ->assertOk()
            ->assertSee('Esperando 25 min')
            ->assertDontSee('<html', false);
    }

    public function test_veterinarian_sees_own_patients_by_default_and_clients_cannot_access(): void
    {
        // Nombres fijos: con nombres al azar, dos mascotas podían llamarse igual y la prueba fallaba sola.
        $mine = $this->today('10:00', ['pet_id' => Pet::factory()->create(['name' => 'MascotaPropia'])->id]);
        $other = Appointment::factory()->for($this->veterinarian())->create([
            'pet_id' => Pet::factory()->create(['name' => 'MascotaAjena'])->id,
            'starts_at' => '2030-03-20 10:00',
            'ends_at' => '2030-03-20 10:30',
        ]);

        $this->actingAs($this->vet->user)
            ->get(route('waiting-room.index'))
            ->assertOk()
            ->assertSee($mine->pet->name)
            ->assertDontSee($other->pet->name);

        $this->actingAs($this->clientUser())->get(route('waiting-room.index'))->assertForbidden();
    }
}
