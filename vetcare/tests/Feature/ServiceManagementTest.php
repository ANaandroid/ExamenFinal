<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_only_admin_manages_services(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Receptionist))->get(route('services.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Admin))->get(route('services.index'))->assertOk();
    }

    public function test_admin_creates_a_service(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->post(route('services.store'), ['name' => 'Ecografía', 'price' => 120, 'duration_minutes' => 45, 'active' => '1'])
            ->assertRedirect(route('services.index'));

        $this->assertDatabaseHas('services', ['name' => 'Ecografía', 'duration_minutes' => 45, 'active' => true]);
    }

    public function test_service_with_appointments_is_deactivated_instead_of_deleted(): void
    {
        $service = Service::factory()->create();
        Appointment::factory()->for($service)->create();

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->delete(route('services.destroy', $service));

        $this->assertModelExists($service);
        $this->assertFalse($service->fresh()->active);
    }
}
