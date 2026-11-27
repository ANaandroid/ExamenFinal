<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Models\Vaccination;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

/**
 * Prueba de humo: cada pantalla carga sin errores para cada rol, con los
 * datos de demostración (en modo estricto, detecta consultas N+1).
 */
class PagesRenderTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoSeeder::class);
    }

    public function test_staff_pages_render(): void
    {
        $appointment = Appointment::query()->upcoming()->firstOrFail();
        $pet = Vaccination::firstOrFail()->pet;

        foreach ([UserRole::Admin, UserRole::Receptionist, UserRole::Veterinarian] as $role) {
            $this->actingAs($this->userWithRole($role));

            foreach ([
                route('dashboard'),
                route('appointments.index'),
                route('appointments.index', ['history' => 1, 'search' => 'a']),
                route('appointments.calendar'),
                route('appointments.create'),
                route('appointments.show', $appointment),
                route('clients.index', ['search' => 'a']),
                route('clients.create'),
                route('clients.show', $pet->client),
                route('clients.edit', $pet->client),
                route('pets.index', ['species' => 'perro']),
                route('pets.create'),
                route('pets.show', $pet),
                route('pets.edit', $pet),
            ] as $url) {
                $this->get($url)->assertOk();
            }
        }

        $this->actingAs($this->userWithRole(UserRole::Admin));
        $this->get(route('appointments.edit', $appointment))->assertOk();
        $this->get(route('services.index'))->assertOk();
        $this->get(route('services.create'))->assertOk();
    }

    public function test_client_portal_pages_render(): void
    {
        $this->actingAs(User::where('email', 'cliente@vetcare.test')->firstOrFail());

        foreach ([route('dashboard'), route('appointments.index'), route('appointments.create'), route('pets.index'), route('pets.create')] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
