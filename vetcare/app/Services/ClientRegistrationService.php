<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crea la cuenta de un dueño de mascota que se registra en el portal.
 */
class ClientRegistrationService
{
    /**
     * Si la recepción ya había registrado a esta persona con el mismo correo,
     * la ficha NO se vincula todavía: se espera a que verifique su correo
     * (ver linkExistingClient), para que nadie acceda a datos ajenos solo
     * por conocer un correo.
     *
     * @param  array{first_name: string, last_name: string, phone: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim("{$data['first_name']} {$data['last_name']}"),
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'], // el modelo la encripta (cast "hashed")
            ]);
            $user->assignRole(UserRole::Client);

            if ($this->unlinkedClientFor($user->email) === null) {
                Client::create([
                    'user_id' => $user->id,
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                ]);
            }

            return $user;
        });
    }

    /**
     * Vincula la ficha registrada por la recepción con la cuenta, una vez que
     * el usuario demostró que el correo es suyo.
     */
    public function linkExistingClient(User $user): void
    {
        if (! $user->hasVerifiedEmail() || ! $user->isClient() || $user->client()->exists()) {
            return;
        }

        $this->unlinkedClientFor($user->email)?->user()->associate($user)->save();
    }

    /** Ficha de dueño sin cuenta que usa ese correo. */
    private function unlinkedClientFor(string $email): ?Client
    {
        return Client::query()->whereNull('user_id')->where('email', $email)->first();
    }
}
