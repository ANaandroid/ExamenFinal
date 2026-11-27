<?php

namespace Tests\Unit\Enums;

use App\Enums\AppointmentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AppointmentStatusTest extends TestCase
{
    /** @return array<string, array{AppointmentStatus, bool, bool}> */
    public static function statuses(): array
    {
        return [
            'pendiente' => [AppointmentStatus::Pending, true, true],
            'confirmada' => [AppointmentStatus::Confirmed, true, true],
            'atendida' => [AppointmentStatus::Completed, false, true],
            'cancelada' => [AppointmentStatus::Cancelled, false, false],
            'no asistió' => [AppointmentStatus::NoShow, false, false],
        ];
    }

    #[DataProvider('statuses')]
    public function test_open_and_blocking_rules(AppointmentStatus $status, bool $open, bool $blocksSchedule): void
    {
        $this->assertSame($open, $status->isOpen());
        $this->assertSame($blocksSchedule, in_array($status, AppointmentStatus::blocking(), true));
    }

    public function test_every_status_has_a_label_and_badge(): void
    {
        foreach (AppointmentStatus::cases() as $status) {
            $this->assertNotEmpty($status->label());
            $this->assertStringContainsString('bg-', $status->badgeClasses());
        }
    }

    public function test_closed_statuses_have_no_next_status(): void
    {
        $this->assertTrue(AppointmentStatus::Pending->canTransitionTo(AppointmentStatus::Confirmed));
        $this->assertTrue(AppointmentStatus::Confirmed->canTransitionTo(AppointmentStatus::Completed));
        $this->assertFalse(AppointmentStatus::Confirmed->canTransitionTo(AppointmentStatus::Pending));
        $this->assertFalse(AppointmentStatus::Pending->canTransitionTo(AppointmentStatus::Pending));

        foreach ([AppointmentStatus::Completed, AppointmentStatus::Cancelled, AppointmentStatus::NoShow] as $closed) {
            $this->assertSame([], $closed->nextStatuses());
        }
    }
}
