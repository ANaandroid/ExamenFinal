<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Services\StaffService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('vetcare:create-admin')]
#[Description('Crea una cuenta de administrador (primer acceso en producción)')]
class CreateAdmin extends Command
{
    public function handle(StaffService $staff): int
    {
        $data = [
            'name' => text('Nombre completo', required: true),
            'email' => mb_strtolower(text('Correo electrónico', required: true)),
            'password' => password('Contraseña', required: true),
        ];
        $data['password_confirmation'] = password('Repite la contraseña', required: true);

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = $staff->create(
            ['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'active' => true],
            UserRole::Admin,
        );

        $this->info("Administrador creado: {$admin->email}");

        return self::SUCCESS;
    }
}
