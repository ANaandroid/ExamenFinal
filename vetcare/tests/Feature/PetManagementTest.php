<?php

namespace Tests\Feature;

use App\Enums\PetSex;
use App\Enums\PetSpecies;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Pet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PetManagementTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, mixed> */
    private function petData(array $overrides = []): array
    {
        return [
            'name' => 'Toby',
            'species' => PetSpecies::Dog->value,
            'sex' => PetSex::Male->value,
            'breed' => 'Mestizo',
            ...$overrides,
        ];
    }

    public function test_client_registers_pet_always_under_own_name(): void
    {
        $client = $this->clientUser();
        $stranger = Client::factory()->create();

        // Aunque envíe el id de otro dueño, la mascota queda a su nombre.
        $this->actingAs($client)
            ->post(route('pets.store'), $this->petData(['client_id' => $stranger->id, 'deceased' => '1']))
            ->assertRedirect();

        $pet = Pet::sole();
        $this->assertTrue($pet->client->is($client->client));
        $this->assertFalse($pet->deceased); // solo el personal puede marcarlo
        $this->assertSame(PetSpecies::Dog, $pet->species);
    }

    public function test_receptionist_registers_pet_with_photo(): void
    {
        Storage::fake('public');
        $owner = Client::factory()->create();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->post(route('pets.store'), $this->petData([
                'client_id' => $owner->id,
                'photo' => UploadedFile::fake()->image('toby.jpg'),
            ]))
            ->assertRedirect();

        $pet = Pet::sole();
        $this->assertTrue($pet->client->is($owner));
        Storage::disk('public')->assertExists($pet->photo_path);
    }

    public function test_species_must_be_a_valid_option(): void
    {
        $this->actingAs($this->clientUser())
            ->post(route('pets.store'), $this->petData(['species' => 'dragon']))
            ->assertSessionHasErrors('species');
    }

    public function test_client_cannot_view_or_edit_someone_elses_pet(): void
    {
        $pet = Pet::factory()->create();
        $client = $this->clientUser();

        $this->actingAs($client)->get(route('pets.show', $pet))->assertForbidden();
        $this->actingAs($client)->put(route('pets.update', $pet), $this->petData())->assertForbidden();
    }

    public function test_client_only_lists_own_pets(): void
    {
        $client = $this->clientUser();
        $own = $this->petOf($client);
        $other = Pet::factory()->create(['name' => 'AjenoXYZ']);

        $this->actingAs($client)
            ->get(route('pets.index'))
            ->assertOk()
            ->assertSee($own->name)
            ->assertDontSee($other->name);
    }
}
