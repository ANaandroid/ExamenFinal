<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Notifications\Messages\MailMessage;

class AppointmentCancelled extends ClientMailNotification
{
    public function __construct(public readonly Appointment $appointment) {}

    public function toMail(Client $notifiable): MailMessage
    {
        $a = $this->appointment;

        $mail = $this->message($notifiable, 'Cita cancelada')
            ->line("Se canceló la cita de {$a->pet->name} del ".$a->starts_at->translatedFormat('d/m/Y \a \l\a\s H:i').'.');

        if ($a->cancellation_reason) {
            $mail->line("Motivo: {$a->cancellation_reason}");
        }

        return $mail->action('Reservar otra cita', route('appointments.create', ['pet_id' => $a->pet_id]));
    }
}
