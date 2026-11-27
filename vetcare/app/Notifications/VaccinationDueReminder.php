<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\Vaccination;
use Illuminate\Notifications\Messages\MailMessage;

class VaccinationDueReminder extends ClientMailNotification
{
    public function __construct(public readonly Vaccination $vaccination) {}

    public function toMail(Client $notifiable): MailMessage
    {
        $v = $this->vaccination;

        return $this->message($notifiable, "{$v->type->label()} por vencer")
            ->line("A {$v->pet->name} le toca su próxima dosis de **{$v->name}** el ".$v->next_dose_at->format('d/m/Y').'.')
            ->action('Reservar una cita', route('appointments.create', ['pet_id' => $v->pet_id]));
    }
}
