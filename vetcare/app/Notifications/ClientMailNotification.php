<?php

namespace App\Notifications;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base de los correos al dueño de la mascota: se envían en cola, solo
 * después de confirmar la transacción y solo si el cliente tiene correo.
 */
abstract class ClientMailNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /** @return list<string> */
    public function via(Client $notifiable): array
    {
        return filled($notifiable->email) ? ['mail'] : [];
    }

    abstract public function toMail(Client $notifiable): MailMessage;

    protected function message(Client $notifiable, string $subject): MailMessage
    {
        $clinic = config('vetcare.clinic');

        return (new MailMessage)
            ->subject("{$subject} — {$clinic['name']}")
            ->greeting("Hola, {$notifiable->first_name}:")
            ->salutation("Saludos,\n{$clinic['name']} · Tel. {$clinic['phone']}");
    }
}
