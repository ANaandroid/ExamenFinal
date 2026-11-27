<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ([User::ROLE_ADMIN, User::ROLE_VET, User::ROLE_RECEPTION, User::ROLE_CLIENT] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
