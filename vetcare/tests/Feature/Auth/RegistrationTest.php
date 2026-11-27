<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'Ana',
            'last_name' => 'Torres',
            'phone' => '999888777',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        // El registro público crea un cliente con rol "cliente".
        $user = User::where('email', 'test@example.com')->first();
        $this->assertTrue($user->hasRole(UserRole::Client));
        $this->assertDatabaseHas('clients', ['user_id' => $user->id, 'first_name' => 'Ana', 'phone' => '999888777']);
    }

    public function test_registration_links_existing_client_by_email(): void
    {
        $client = Client::factory()->create(['email' => 'existe@example.com']);

        $this->post('/register', [
            'first_name' => 'Luis',
            'last_name' => 'Pérez',
            'phone' => '911222333',
            'email' => 'existe@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertSame(auth()->id(), $client->fresh()->user_id);
        $this->assertSame(1, Client::count());
    }
}
