<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Client;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentRescheduled extends ClientMailNotification
{
    public function __construct(
        public readonly Appointment $appointment,
        public readonly CarbonInterface $previousStartsAt,
    ) {}

    public function toMail(Client $notifiable): MailMessage
    {
        $a = $this->appointment;

        return $this->message($notifiable, 'Cita reprogramada')
            ->line("La cita de {$a->pet->name} del ".$this->previousStartsAt->translatedFormat('d/m/Y H:i').' cambió.')
            ->line('Nueva fecha: **'.$a->starts_at->translatedFormat('l d \d\e F \a \l\a\s H:i').'** con '.$a->veterinarian->name.'.')
            ->action('Ver mi cita', route('appointments.show', $a));
    }
}
