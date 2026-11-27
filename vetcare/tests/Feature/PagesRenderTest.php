<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Product;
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
                route('waiting-room.index'),
                route('appointments.index'),
                route('appointments.index', ['history' => 1, 'search' => 'a']),
                route('appointments.calendar'),
                route('appointments.create'),
                route('appointments.show', $appointment),
                route('clients.index', ['search' => 'a']),
                route('clients.show', $pet->client),
                route('pets.index', ['species' => 'perro']),
                route('pets.create'),
                route('pets.show', $pet),
                route('pets.edit', $pet),
                route('products.index', ['low_stock' => 1]),
                route('products.show', Product::firstOrFail()),
            ] as $url) {
                $this->get($url)->assertOk();
            }
        }

        // Datos de contacto de los clientes: solo recepción y administrador.
        foreach ([UserRole::Admin, UserRole::Receptionist] as $role) {
            $this->actingAs($this->userWithRole($role));
            $this->get(route('clients.create'))->assertOk();
            $this->get(route('clients.edit', $pet->client))->assertOk();
        }

        $vet = User::where('email', 'vet@vetcare.test')->firstOrFail();

        $this->actingAs($this->userWithRole(UserRole::Admin));
        foreach ([
            route('appointments.edit', $appointment),
            route('services.index'),
            route('services.create'),
            route('staff.index'),
            route('staff.create'),
            route('staff.edit', $vet),
            route('staff.schedule.edit', $vet),
            route('vaccinations.create', $pet),
            route('products.create'),
            route('cash.index'),
            route('charges.index'),
            route('counter-sale.create'),
            route('invoices.index'),
            route('products.edit', Product::firstOrFail()),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_client_portal_pages_render(): void
    {
        $this->actingAs(User::where('email', 'cliente@vetcare.test')->firstOrFail());

        foreach ([route('dashboard'), route('appointments.index'), route('appointments.create'), route('pets.index'), route('pets.create')] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
