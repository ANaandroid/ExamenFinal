<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\ClientRegistrationService;
use Illuminate\Auth\Events\Verified;

/**
 * Al verificar el correo, se vincula la ficha de cliente que la recepción
 * había registrado con ese mismo correo.
 */
class LinkClientAfterEmailVerification
{
    public function __construct(private readonly ClientRegistrationService $registration) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->registration->linkExistingClient($event->user);
        }
    }
}
