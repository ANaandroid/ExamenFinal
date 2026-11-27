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

            // Si la recepción ya había registrado a esta persona con el mismo
            // correo, se vincula esa ficha en lugar de crear un duplicado.
            $client = Client::query()->whereNull('user_id')->where('email', $data['email'])->first()
                ?? new Client(['email' => $data['email']]);

            $client->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
            ]);
            $client->user()->associate($user)->save();

            return $user;
        });
    }
}
