<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Veterinarian;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Reglas de negocio de la agenda: horarios disponibles y validación
 * de que una cita no se cruce con otra ni quede fuera del horario.
 */
class AppointmentScheduler
{
    /** Cada cuántos minutos se ofrece un horario. */
    public const SLOT_STEP_MINUTES = 30;

    /**
     * Horarios libres de un veterinario para un servicio en una fecha.
     *
     * @return Collection<int, string> horas en formato H:i
     */
    public function availableSlots(Veterinarian $vet, CarbonInterface $date, Service $service, ?int $ignoreAppointmentId = null): Collection
    {
        $blocks = $this->blocksFor($vet, $date);

        if ($blocks->isEmpty()) {
            return collect();
        }

        $busy = Appointment::query()
            ->where('veterinarian_id', $vet->id)
            ->whereIn('status', Appointment::BLOCKING_STATUSES)
            ->whereDate('starts_at', $date->toDateString())
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->get(['starts_at', 'ends_at']);

        $slots = collect();
        $now = now();

        foreach ($blocks as $block) {
            $cursor = $this->at($date, $block->start_time);
            $blockEnd = $this->at($date, $block->end_time);

            while ($cursor->copy()->addMinutes($service->duration_minutes)->lte($blockEnd)) {
                $end = $cursor->copy()->addMinutes($service->duration_minutes);

                $isFree = $busy->doesntContain(
                    fn ($a) => $a->starts_at->lt($end) && $a->ends_at->gt($cursor)
                );

                if ($isFree && $cursor->gt($now)) {
                    $slots->push($cursor->format('H:i'));
                }

                $cursor->addMinutes(self::SLOT_STEP_MINUTES);
            }
        }

        return $slots->unique()->values();
    }

    /**
     * Valida una cita. Devuelve el mensaje de error o null si es válida.
     */
    public function validate(Veterinarian $vet, int $petId, CarbonInterface $start, Service $service, ?int $ignoreAppointmentId = null): ?string
    {
        $end = $start->copy()->addMinutes($service->duration_minutes);

        if (! $vet->active) {
            return 'El veterinario seleccionado no está disponible.';
        }

        if ($start->lte(now())) {
            return 'La cita debe programarse en una fecha y hora futura.';
        }

        $insideSchedule = $this->blocksFor($vet, $start)->contains(
            fn (Schedule $b) => $start->gte($this->at($start, $b->start_time))
                && $end->lte($this->at($start, $b->end_time))
        );

        if (! $insideSchedule) {
            return 'El horario elegido está fuera del horario de atención del veterinario.';
        }

        if (Appointment::overlapping($vet->id, $start, $end, $ignoreAppointmentId)->exists()) {
            return 'El veterinario ya tiene una cita en ese horario. Elige otro.';
        }

        $petBusy = Appointment::query()
            ->where('pet_id', $petId)
            ->whereIn('status', Appointment::BLOCKING_STATUSES)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->exists();

        if ($petBusy) {
            return 'La mascota ya tiene otra cita en ese horario.';
        }

        return null;
    }

    /** @return Collection<int, Schedule> */
    private function blocksFor(Veterinarian $vet, CarbonInterface $date): Collection
    {
        return $vet->schedules()->where('day_of_week', $date->dayOfWeek)->get();
    }

    private function at(CarbonInterface $date, string $time): Carbon
    {
        return Carbon::parse($date->toDateString().' '.$time);
    }
}
