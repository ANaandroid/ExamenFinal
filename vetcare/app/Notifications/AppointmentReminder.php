<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentReminder extends ClientMailNotification
{
    public function __construct(public readonly Appointment $appointment) {}

    public function toMail(Client $notifiable): MailMessage
    {
        $a = $this->appointment;

        return $this->message($notifiable, 'Recordatorio de cita')
            ->line("Te recordamos la cita de {$a->pet->name}: **".$a->starts_at->translatedFormat('l d \d\e F \a \l\a\s H:i').'**.')
            ->line("{$a->service->name} con {$a->veterinarian->name}.")
            ->line('Si no puedes asistir, cancélala desde el portal para liberar el horario.')
            ->action('Ver mi cita', route('appointments.show', $a));
    }
}
