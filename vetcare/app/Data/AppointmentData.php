<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Datos ya validados para reservar o reprogramar una cita.
 */
final readonly class AppointmentData
{
    public function __construct(
        public int $petId,
        public int $veterinarianId,
        public int $serviceId,
        public CarbonImmutable $startsAt,
        public ?string $reason = null,
        public ?string $notes = null,
    ) {}
}
