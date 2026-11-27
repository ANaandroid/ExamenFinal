<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_receptionist_registers_a_client(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->post(route('clients.store'), [
                'first_name' => 'Juan',
                'last_name' => 'Pérez',
                'document_number' => '12345678',
                'phone' => '999111222',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clients', ['document_number' => '12345678', 'first_name' => 'Juan']);
    }

    public function test_document_number_must_be_unique(): void
    {
        Client::factory()->create(['document_number' => '12345678']);

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->post(route('clients.store'), [
                'first_name' => 'Ana', 'last_name' => 'Ruiz', 'document_number' => '12345678', 'phone' => '1',
            ])
            ->assertSessionHasErrors('document_number');
    }

    public function test_updating_a_client_keeps_its_own_document_number(): void
    {
        $client = Client::factory()->create(['document_number' => '12345678']);

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->put(route('clients.update', $client), [
                'first_name' => 'Nuevo', 'last_name' => $client->last_name,
                'document_number' => '12345678', 'phone' => $client->phone,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nuevo', $client->fresh()->first_name);
    }

    public function test_clients_section_is_only_for_staff(): void
    {
        $this->actingAs($this->clientUser())->get(route('clients.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Veterinarian))->get(route('clients.index'))->assertOk();
    }

    public function test_veterinarian_cannot_delete_clients(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->userWithRole(UserRole::Veterinarian))
            ->delete(route('clients.destroy', $client))
            ->assertForbidden();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->delete(route('clients.destroy', $client))
            ->assertRedirect();

        $this->assertSoftDeleted($client);
    }
}
