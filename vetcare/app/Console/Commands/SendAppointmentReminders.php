<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('vetcare:send-appointment-reminders')]
#[Description('Envía el recordatorio de las citas de las próximas horas (una sola vez por cita)')]
class SendAppointmentReminders extends Command
{
    public function handle(): int
    {
        $hours = (int) config('vetcare.reminders.appointment_hours_before');
        $sent = 0;

        Appointment::query()
            ->with(['pet.client', 'service', 'veterinarian.user'])
            ->whereIn('status', AppointmentStatus::open())
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])
            ->chunkById(100, function ($appointments) use (&$sent) {
                foreach ($appointments as $appointment) {
                    // Marca primero de forma atómica: si otro proceso ya la tomó, no se repite.
                    $claimed = Appointment::query()->whereKey($appointment->id)->whereNull('reminder_sent_at')->update(['reminder_sent_at' => now()]);

                    if ($claimed && $appointment->pet?->client) {
                        $appointment->pet->client->notify(new AppointmentReminder($appointment));
                        $sent++;
                    }
                }
            });

        $this->info("Recordatorios de cita enviados: {$sent}.");

        return self::SUCCESS;
    }
}
