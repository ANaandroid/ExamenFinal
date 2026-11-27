<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_only_active_services(): void
    {
        Service::factory()->create(['name' => 'Consulta general']);
        Service::factory()->create(['name' => 'Servicio retirado', 'active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Consulta general')
            ->assertDontSee('Servicio retirado');
    }
}
