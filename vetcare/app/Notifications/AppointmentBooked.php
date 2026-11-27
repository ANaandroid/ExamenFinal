<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentBooked extends ClientMailNotification
{
    public function __construct(public readonly Appointment $appointment) {}

    public function toMail(Client $notifiable): MailMessage
    {
        $a = $this->appointment;

        return $this->message($notifiable, 'Cita reservada')
            ->line("Registramos la cita de {$a->pet->name}:")
            ->line('**'.$a->service->name.'** con '.$a->veterinarian->name.', el '.$a->starts_at->translatedFormat('l d \d\e F \a \l\a\s H:i').'.')
            ->line("Estado: {$a->status->label()}.")
            ->action('Ver mi cita', route('appointments.show', $a));
    }
}
