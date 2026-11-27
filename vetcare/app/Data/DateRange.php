<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Rango de fechas cerrado [from 00:00, to 23:59:59] para reportes.
 */
final readonly class DateRange
{
    public CarbonImmutable $from;

    public CarbonImmutable $to;

    public function __construct(CarbonImmutable $from, CarbonImmutable $to)
    {
        $this->from = $from->startOfDay();
        $this->to = $to->endOfDay();
    }

    /** @return array{0: string, 1: string} para whereBetween */
    public function bounds(): array
    {
        return [$this->from->toDateTimeString(), $this->to->toDateTimeString()];
    }
}
