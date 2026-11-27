<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VaccinationType;
use App\Models\Pet;
use App\Models\Vaccination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class VaccinationTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, mixed> */
    private function doseData(array $overrides = []): array
    {
        return [
            'type' => VaccinationType::Vaccine->value,
            'name' => 'Antirrábica',
            'batch_number' => 'L-1234',
            'applied_at' => '2030-03-15',
            ...$overrides,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-03-20 10:00');
    }

    public function test_veterinarian_records_vaccine_and_next_dose_is_calculated(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)->get(route('vaccinations.create', $pet))->assertOk();

        $this->actingAs($vet->user)
            ->post(route('vaccinations.store', $pet), $this->doseData())
            ->assertRedirect(route('pets.show', $pet));

        $dose = Vaccination::sole();
        $this->assertTrue($dose->pet->is($pet));
        $this->assertTrue($dose->veterinarian->is($vet));
        $this->assertSame('2031-03-15', $dose->next_dose_at->toDateString()); // vacuna: 12 meses
    }

    public function test_deworming_uses_its_own_interval_and_explicit_date_wins(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), $this->doseData([
            'type' => VaccinationType::Deworming->value,
            'name' => 'Praziquantel',
        ]));
        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), $this->doseData([
            'name' => 'Séxtuple',
            'next_dose_at' => '2030-04-05',
        ]));

        $this->assertSame('2030-06-15', Vaccination::where('name', 'Praziquantel')->sole()->next_dose_at->toDateString());
        $this->assertSame('2030-04-05', Vaccination::where('name', 'Séxtuple')->sole()->next_dose_at->toDateString());
    }

    public function test_final_dose_has_no_next_dose(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), $this->doseData(['final_dose' => '1']));

        $this->assertNull(Vaccination::sole()->next_dose_at);
    }

    public function test_new_dose_supersedes_the_previous_one_of_the_same_vaccine(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();
        $previous = Vaccination::factory()->for($pet)->create([
            'name' => 'Antirrábica',
            'applied_at' => '2029-03-25',
            'next_dose_at' => '2030-03-25', // por vencer
        ]);
        $other = Vaccination::factory()->for($pet)->create(['name' => 'Séxtuple', 'applied_at' => '2029-03-25', 'next_dose_at' => '2030-03-28']);

        $this->assertSame(2, Vaccination::dueWithin(15)->count());

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), $this->doseData());

        $this->assertTrue($previous->fresh()->isSuperseded());
        $this->assertFalse($other->fresh()->isSuperseded());
        $this->assertSame([$other->id], Vaccination::dueWithin(15)->pluck('id')->all());

        // Al borrar la dosis nueva, la anterior vuelve a contar.
        $latest = Vaccination::latest('id')->first();
        $this->actingAs($vet->user)->delete(route('vaccinations.destroy', $latest))->assertRedirect();
        $this->assertFalse($previous->fresh()->isSuperseded());
    }

    public function test_dates_are_validated(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)
            ->post(route('vaccinations.store', $pet), $this->doseData([
                'applied_at' => '2030-04-01', // futura
                'type' => 'vitamina',
            ]))
            ->assertSessionHasErrors(['applied_at', 'type']);

        $this->actingAs($vet->user)
            ->post(route('vaccinations.store', $pet), $this->doseData(['next_dose_at' => '2030-03-01']))
            ->assertSessionHasErrors('next_dose_at');

        $this->assertSame(0, Vaccination::count());
    }

    public function test_only_veterinarians_and_admin_record_doses(): void
    {
        $owner = $this->clientUser();
        $pet = $this->petOf($owner);

        foreach ([$owner, $this->userWithRole(UserRole::Receptionist)] as $user) {
            $this->actingAs($user)->post(route('vaccinations.store', $pet), $this->doseData())->assertForbidden();
        }

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->post(route('vaccinations.store', $pet), $this->doseData())
            ->assertRedirect();

        $this->assertSame(1, Vaccination::count());
    }

    public function test_deceased_pet_does_not_accept_new_doses(): void
    {
        $pet = Pet::factory()->create(['deceased' => true]);

        $this->actingAs($this->veterinarian()->user)
            ->post(route('vaccinations.store', $pet), $this->doseData())
            ->assertForbidden();
    }

    public function test_only_the_applying_veterinarian_or_admin_edits_a_dose(): void
    {
        $vet = $this->veterinarian();
        $dose = Vaccination::factory()->for($vet)->create(['name' => 'Antirrábica']);

        $this->actingAs($this->veterinarian()->user)
            ->put(route('vaccinations.update', $dose), $this->doseData())
            ->assertForbidden();

        $this->actingAs($vet->user)->get(route('vaccinations.edit', $dose))->assertOk();
        $this->actingAs($vet->user)
            ->put(route('vaccinations.update', $dose), $this->doseData(['batch_number' => 'L-9999']))
            ->assertRedirect(route('pets.show', $dose->pet_id));

        $this->assertSame('L-9999', $dose->fresh()->batch_number);
    }

    public function test_owner_sees_the_card_but_cannot_edit_it(): void
    {
        $owner = $this->clientUser();
        $dose = Vaccination::factory()->for($this->petOf($owner))->create(['name' => 'Triple felina']);

        $this->actingAs($owner)
            ->get(route('pets.show', $dose->pet))
            ->assertOk()
            ->assertSee('Triple felina')
            ->assertDontSee('Registrar dosis');

        $this->actingAs($owner)->get(route('vaccinations.edit', $dose))->assertForbidden();
    }
}
