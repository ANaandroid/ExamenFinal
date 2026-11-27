<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Pet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

/**
 * Decisiones de permisos del veterinario y límites de peticiones.
 */
class AccessDecisionsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_veterinarian_cannot_create_or_edit_client_contact_data(): void
    {
        $vet = $this->veterinarian()->user;
        $client = Client::factory()->create(['phone' => '111']);

        $this->actingAs($vet)->get(route('clients.show', $client))->assertOk()->assertDontSee(route('clients.edit', $client));
        $this->actingAs($vet)->get(route('clients.edit', $client))->assertForbidden();
        $this->actingAs($vet)->put(route('clients.update', $client), ['first_name' => 'X', 'last_name' => 'Y', 'phone' => '999'])->assertForbidden();
        $this->actingAs($vet)->post(route('clients.store'), ['first_name' => 'X', 'last_name' => 'Y', 'phone' => '999'])->assertForbidden();

        $this->assertSame('111', $client->fresh()->phone);
    }

    public function test_veterinarian_edits_pet_clinical_data_but_not_its_owner(): void
    {
        $vet = $this->veterinarian()->user;
        $pet = Pet::factory()->create();
        $originalOwner = $pet->client_id;

        $this->actingAs($vet)
            ->put(route('pets.update', $pet), [
                'client_id' => Client::factory()->create()->id,
                'name' => $pet->name,
                'species' => $pet->species->value,
                'sex' => $pet->sex->value,
                'allergies' => 'Penicilina',
            ])
            ->assertRedirect();

        $pet->refresh();
        $this->assertSame('Penicilina', $pet->allergies);
        $this->assertSame($originalOwner, $pet->client_id);
    }

    public function test_receptionist_still_manages_clients(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->post(route('clients.store'), ['first_name' => 'Ana', 'last_name' => 'Ruiz', 'phone' => '999'])
            ->assertRedirect();

        $this->assertSame(1, Client::count());
    }

    public function test_registration_is_rate_limited(): void
    {
        config(['vetcare.rate_limits.registration' => 2]);

        foreach (range(1, 2) as $i) {
            $this->post('/register', [])->assertSessionHasErrors();
        }

        $this->post('/register', [])->assertTooManyRequests();
    }

    public function test_available_slots_endpoint_is_rate_limited(): void
    {
        config(['vetcare.rate_limits.available_slots' => 1]);
        $user = $this->clientUser();

        $this->actingAs($user)->getJson(route('appointments.slots'))->assertUnprocessable();
        $this->actingAs($user)->getJson(route('appointments.slots'))->assertTooManyRequests();
    }
}
