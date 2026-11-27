<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Client;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, list<string>> sección => etiquetas */
    private function menu(UserRole|string $who): array
    {
        $user = $who === 'client' ? $this->clientUser() : ($who === UserRole::Veterinarian ? $this->veterinarian()->user : $this->userWithRole($who));

        return collect(Navigation::sections($user))->mapWithKeys(fn ($s) => [$s['label'] => array_column($s['items'], 'label')])->all();
    }

    public function test_sidebar_sections_follow_policies(): void
    {
        $this->assertSame([
            'Atención' => ['Panel', 'Sala de espera', 'Agenda', 'Citas'],
            'Pacientes' => ['Clientes', 'Mascotas'],
            'Gestión' => ['Caja', 'Inventario', 'Reportes'],
            'Configuración' => ['Personal', 'Servicios'],
        ], $this->menu(UserRole::Admin));

        $this->assertSame([
            'Atención' => ['Panel', 'Sala de espera', 'Agenda', 'Citas'],
            'Pacientes' => ['Clientes', 'Mascotas'],
            'Gestión' => ['Inventario'],
        ], $this->menu(UserRole::Veterinarian));

        $this->assertSame(['Mi portal' => ['Inicio', 'Mis citas', 'Mis mascotas']], $this->menu('client'));
    }

    public function test_layout_has_sidebar_breadcrumbs_theme_toggle_and_toasts(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('aria-label="Menú principal"', false)
            ->assertSee('aria-label="Migas de pan"', false)
            ->assertSeeInOrder(['Inicio', 'Pacientes', 'Clientes', $client->full_name])
            ->assertSee('Cambiar entre modo claro y oscuro');

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->withSession(['success' => 'Guardado correctamente'])
            ->get(route('dashboard'))
            ->assertSee('data-toast="success"', false)
            ->assertSee('Guardado correctamente');
    }

    public function test_theme_script_respects_saved_preference_and_system(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertStringContainsString("localStorage.getItem('vetcare-theme')", $html);
        $this->assertStringContainsString('prefers-color-scheme: dark', $html);
    }

    public function test_empty_states_offer_an_action(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('No se encontraron clientes')
            ->assertSee(route('clients.create'));
    }
}
