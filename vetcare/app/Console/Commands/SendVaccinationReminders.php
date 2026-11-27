<?php

namespace App\Console\Commands;

use App\Models\Vaccination;
use App\Notifications\VaccinationDueReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('vetcare:send-vaccination-reminders')]
#[Description('Avisa a los dueños de las vacunas y desparasitaciones por vencer (una sola vez por dosis)')]
class SendVaccinationReminders extends Command
{
    public function handle(): int
    {
        $days = (int) config('vetcare.reminders.vaccination_days_before');
        $sent = 0;

        Vaccination::query()
            ->with('pet.client')
            ->dueWithin($days)
            ->whereNull('reminder_sent_at')
            ->whereHas('pet', fn (Builder $q) => $q->alive()->withoutTrashed()) // excluye mascotas fallecidas o eliminadas
            ->chunkById(100, function ($vaccinations) use (&$sent) {
                foreach ($vaccinations as $vaccination) {
                    $claimed = Vaccination::query()->whereKey($vaccination->id)->whereNull('reminder_sent_at')->update(['reminder_sent_at' => now()]);

                    if ($claimed && $vaccination->pet->client) {
                        $vaccination->pet->client->notify(new VaccinationDueReminder($vaccination));
                        $sent++;
                    }
                }
            });

        $this->info("Recordatorios de vacunas enviados: {$sent}.");

        return self::SUCCESS;
    }
}
