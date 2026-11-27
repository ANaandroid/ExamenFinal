<?php

namespace Tests\Concerns;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Pet;
use App\Models\User;
use App\Models\Veterinarian;

/**
 * Ayudantes para crear usuarios con rol y datos básicos en las pruebas.
 */
trait CreatesClinicData
{
    protected function userWithRole(UserRole $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    /** Usuario cliente con su ficha de dueño. */
    protected function clientUser(): User
    {
        $user = $this->userWithRole(UserRole::Client);
        Client::factory()->for($user)->create();

        return $user;
    }

    protected function petOf(User $owner): Pet
    {
        return Pet::factory()->for($owner->client)->create();
    }

    /** Veterinario que atiende de lunes a sábado de 09:00 a 18:00. */
    protected function veterinarian(): Veterinarian
    {
        $vet = Veterinarian::factory()->withFullSchedule()->create();
        $vet->user->assignRole(UserRole::Veterinarian);

        return $vet;
    }
}
