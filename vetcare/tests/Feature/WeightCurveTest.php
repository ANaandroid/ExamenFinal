<?php

namespace Tests\Feature;

use App\Models\MedicalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class WeightCurveTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_weight_history_is_ordered_and_skips_visits_without_weight(): void
    {
        $owner = $this->clientUser();
        $pet = $this->petOf($owner);
        MedicalRecord::factory()->for($pet)->create(['visit_date' => '2030-03-01 10:00', 'weight' => 12.5]);
        MedicalRecord::factory()->for($pet)->create(['visit_date' => '2030-01-01 10:00', 'weight' => 10]);
        MedicalRecord::factory()->for($pet)->create(['visit_date' => '2030-02-01 10:00', 'weight' => null]);

        $this->assertSame(
            [['date' => '01/01/2030', 'weight' => 10.0], ['date' => '01/03/2030', 'weight' => 12.5]],
            $pet->load('medicalRecords')->weightHistory()->all(),
        );

        $this->actingAs($owner)
            ->get(route('pets.show', $pet))
            ->assertOk()
            ->assertSee('id="weight-chart"', false)
            ->assertSee('01\/03\/2030', false);
    }

    public function test_chart_needs_at_least_two_weights(): void
    {
        $owner = $this->clientUser();
        $pet = $this->petOf($owner);
        MedicalRecord::factory()->for($pet)->create(['weight' => 8]);

        $this->actingAs($owner)
            ->get(route('pets.show', $pet))
            ->assertOk()
            ->assertDontSee('id="weight-chart"', false)
            ->assertSee('al menos dos consultas');
    }
}
