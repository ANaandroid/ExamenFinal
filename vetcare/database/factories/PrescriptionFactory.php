<?php

namespace Database\Factories;

use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prescription>
 */
class PrescriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'medical_record_id' => MedicalRecord::factory(),
            'instructions' => 'Dieta blanda y abundante agua.',
        ];
    }

    public function withItems(int $count = 2): static
    {
        return $this->afterCreating(function (Prescription $prescription) use ($count) {
            foreach (range(1, $count) as $i) {
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'medication' => "Medicamento {$i}",
                    'dose' => '1 tableta',
                    'frequency' => 'cada 12 horas',
                    'duration' => '7 días',
                ]);
            }
        });
    }
}
