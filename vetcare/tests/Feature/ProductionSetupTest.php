<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_only_creates_roles_outside_local(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
        $this->assertSame(count(UserRole::cases()), Role::count());
    }

    public function test_demo_data_can_be_requested_explicitly(): void
    {
        config(['vetcare.seed_demo_data' => true]);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'admin@vetcare.test')->exists());
    }

    public function test_create_admin_command(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('vetcare:create-admin')
            ->expectsQuestion('Nombre completo', 'Ana Admin')
            ->expectsQuestion('Correo electrónico', 'Ana@Clinica.pe')
            ->expectsQuestion('Contraseña', 'clave-segura-1')
            ->expectsQuestion('Repite la contraseña', 'clave-segura-1')
            ->expectsOutputToContain('Administrador creado: ana@clinica.pe')
            ->assertSuccessful();

        $admin = User::where('email', 'ana@clinica.pe')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->active);
        $this->assertTrue($admin->hasVerifiedEmail());
    }

    public function test_create_admin_rejects_invalid_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('vetcare:create-admin')
            ->expectsQuestion('Nombre completo', 'Ana')
            ->expectsQuestion('Correo electrónico', 'no-es-correo')
            ->expectsQuestion('Contraseña', 'clave-segura-1')
            ->expectsQuestion('Repite la contraseña', 'otra')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
