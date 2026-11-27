<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Pet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PetQrTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_public_page_shows_only_contact_data_without_login(): void
    {
        $client = Client::factory()->create([
            'first_name' => 'Marta',
            'phone' => '987 654 321',
            'address' => 'Jr. Secreto 456',
            'document_number' => '44556677',
        ]);
        $pet = Pet::factory()->for($client)->create([
            'name' => 'Toby',
            'allergies' => 'Penicilina',
            'notes' => 'Nota interna',
        ]);

        $this->get(route('pets.public', $pet))
            ->assertOk()
            ->assertSee('Toby')
            ->assertSee('Marta')
            ->assertSee('987 654 321')
            ->assertSee('tel:987654321', false)
            ->assertSee('noindex', false)
            ->assertDontSee('Jr. Secreto 456')
            ->assertDontSee('44556677')
            ->assertDontSee('Penicilina')
            ->assertDontSee('Nota interna')
            ->assertDontSee($client->last_name);

        $this->assertGuest();
    }

    public function test_public_page_uses_the_uuid_not_the_id(): void
    {
        $pet = Pet::factory()->create();

        $this->get('/m/'.$pet->id)->assertNotFound();
        $this->get(route('pets.public', $pet))->assertOk();
        $this->assertStringContainsString($pet->uuid, route('pets.public', $pet));
    }

    public function test_deceased_or_deleted_pets_have_no_public_page(): void
    {
        $deceased = Pet::factory()->create(['deceased' => true]);
        $deleted = Pet::factory()->create();
        $deleted->delete();

        $this->get(route('pets.public', $deceased))->assertNotFound();
        $this->get(route('pets.public', $deleted))->assertNotFound();
    }

    public function test_owner_prints_the_qr_but_other_clients_cannot(): void
    {
        $owner = $this->clientUser();
        $pet = $this->petOf($owner);

        $this->actingAs($owner)->get(route('pets.show', $pet))->assertSee(route('pets.qr', $pet));
        $this->actingAs($owner)
            ->get(route('pets.qr', $pet))
            ->assertOk()
            ->assertSee(route('pets.public', $pet));

        $this->actingAs($this->clientUser())->get(route('pets.qr', $pet))->assertForbidden();
    }
}
