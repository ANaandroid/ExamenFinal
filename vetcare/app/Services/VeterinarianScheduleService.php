<?php

namespace App\Services;

use App\Models\Veterinarian;
use Illuminate\Support\Facades\DB;

/**
 * Horario semanal de atención de un veterinario.
 */
class VeterinarianScheduleService
{
    /**
     * Reemplaza todos los bloques del horario. Las citas ya reservadas no se
     * modifican; el nuevo horario rige para las próximas reservas.
     *
     * @param  list<array{day_of_week: int, start_time: string, end_time: string}>  $blocks  bloques ya validados
     */
    public function replace(Veterinarian $veterinarian, array $blocks): void
    {
        DB::transaction(function () use ($veterinarian, $blocks) {
            $veterinarian->schedules()->delete();
            $veterinarian->schedules()->createMany($blocks);
        });
    }
}
