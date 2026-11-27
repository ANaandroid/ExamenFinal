<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Veterinarian;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reglas de disponibilidad de la agenda: qué horarios están libres y si
 * una cita propuesta respeta el horario de atención y no se cruza con otra.
 *
 * No modifica datos; solo responde preguntas sobre la agenda.
 */
class AppointmentScheduler
{
    /**
     * Horarios libres de un veterinario para un servicio en una fecha.
     *
     * @return Collection<int, string> horas en formato H:i
     */
    public function availableSlots(
        Veterinarian $vet,
        CarbonInterface $date,
        Service $service,
        ?int $ignoreAppointmentId = null,
    ): Collection {
        $blocks = $this->workingBlocks($vet, $date);

        if ($blocks->isEmpty()) {
            return collect();
        }

        $busy = Appointment::query()
            ->forVeterinarian($vet)
            ->blocking()
            ->whereDate('starts_at', $date->toDateString())
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->get(['starts_at', 'ends_at']);

        $step = (int) config('vetcare.slot_minutes');
        $slots = collect();

        foreach ($blocks as $block) {
            $start = $this->at($date, $block->start_time);
            $blockEnd = $this->at($date, $block->end_time);

            for (; $start->addMinutes($service->duration_minutes)->lte($blockEnd); $start = $start->addMinutes($step)) {
                $end = $start->addMinutes($service->duration_minutes);

                $isFree = $busy->doesntContain(
                    fn (Appointment $a) => $a->starts_at->lt($end) && $a->ends_at->gt($start)
                );

                if ($isFree && $start->isFuture()) {
                    $slots->push($start->format('H:i'));
                }
            }
        }

        return $slots->unique()->sort()->values();
    }

    /**
     * Comprueba si se puede agendar la cita. Devuelve el motivo del rechazo,
     * o null si la cita es válida.
     */
    public function rejectionReason(
        Veterinarian $vet,
        int $petId,
        CarbonInterface $start,
        Service $service,
        ?int $ignoreAppointmentId = null,
    ): ?string {
        $end = $start->copy()->addMinutes($service->duration_minutes);

        return match (true) {
            ! $vet->active => 'El veterinario seleccionado no está disponible.',
            ! $service->active => 'El servicio seleccionado no está disponible.',
            ! $start->isFuture() => 'La cita debe programarse en una fecha y hora futura.',
            ! $this->isWithinWorkingHours($vet, $start, $end) => 'El horario elegido está fuera del horario de atención del veterinario.',
            $this->conflicts(Appointment::query()->forVeterinarian($vet), $start, $end, $ignoreAppointmentId) => 'El veterinario ya tiene una cita en ese horario. Elige otro.',
            $this->conflicts(Appointment::query()->where('pet_id', $petId), $start, $end, $ignoreAppointmentId) => 'La mascota ya tiene otra cita en ese horario.',
            default => null,
        };
    }

    private function isWithinWorkingHours(Veterinarian $vet, CarbonInterface $start, CarbonInterface $end): bool
    {
        return $this->workingBlocks($vet, $start)->contains(
            fn (Schedule $block) => $start->gte($this->at($start, $block->start_time))
                && $end->lte($this->at($start, $block->end_time))
        );
    }

    /** @param  Builder<Appointment>  $query */
    private function conflicts(Builder $query, CarbonInterface $start, CarbonInterface $end, ?int $ignoreId): bool
    {
        return $query->blocking()
            ->overlapping($start, $end)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    /** @return Collection<int, Schedule> */
    private function workingBlocks(Veterinarian $vet, CarbonInterface $date): Collection
    {
        return $vet->schedules()->where('day_of_week', $date->dayOfWeek)->get();
    }

    private function at(CarbonInterface $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString().' '.$time);
    }
}
