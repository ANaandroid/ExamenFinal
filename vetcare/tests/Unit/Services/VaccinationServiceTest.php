<?php

namespace Tests\Unit\Services;

use App\Enums\VaccinationType;
use App\Services\VaccinationService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class VaccinationServiceTest extends TestCase
{
    public function test_next_dose_does_not_overflow_into_the_following_month(): void
    {
        $service = app(VaccinationService::class);

        // 30 de noviembre + 3 meses = 28 de febrero (no 2 de marzo).
        $this->assertSame('2031-02-28', $service->nextDoseFor(VaccinationType::Deworming, CarbonImmutable::parse('2030-11-30'))->toDateString());
        $this->assertSame('2031-11-30', $service->nextDoseFor(VaccinationType::Vaccine, CarbonImmutable::parse('2030-11-30'))->toDateString());
    }

    public function test_interval_comes_from_config(): void
    {
        config(['vetcare.next_dose_months.vacuna' => 6]);

        $this->assertSame(6, VaccinationType::Vaccine->defaultIntervalMonths());
    }
}
