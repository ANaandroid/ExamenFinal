<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\Prescription;
use App\Models\Vaccination;
use App\Services\Messaging\WhatsAppLinkBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class WhatsAppLinksTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, array{0: ?string, 1: ?string}> */
    public static function phones(): array
    {
        return [
            'celular local' => ['987 654 321', '51987654321'],
            'con guiones' => ['987-654-321', '51987654321'],
            'con +51' => ['+51 987 654 321', '51987654321'],
            'con 0051' => ['0051987654321', '51987654321'],
            'ya con 51' => ['51987654321', '51987654321'],
            'fijo con 0' => ['(01) 555-0000', '5115550000'],
            'otro país' => ['+1 (305) 555-0100', '13055550100'],
            'muy corto' => ['123', null],
            'vacío' => [null, null],
        ];
    }

    #[DataProvider('phones')]
    public function test_phone_normalization(?string $phone, ?string $expected): void
    {
        $this->assertSame($expected, app(WhatsAppLinkBuilder::class)->normalize($phone));
    }

    public function test_country_code_comes_from_config(): void
    {
        config(['vetcare.whatsapp.country_code' => '591']);

        $this->assertSame('59171234567', app(WhatsAppLinkBuilder::class)->normalize('71234567'));
    }

    public function test_staff_sees_reminder_button_on_upcoming_appointment(): void
    {
        $client = Client::factory()->create(['first_name' => 'Rosa', 'phone' => '987654321']);
        $appointment = Appointment::factory()->for(Pet::factory()->for($client)->state(['name' => 'Toby']))->create();

        $response = $this->actingAs($this->userWithRole(UserRole::Receptionist))->get(route('appointments.show', $appointment));

        $response->assertOk()->assertSee('https://wa.me/51987654321?text=', false);
        $this->assertStringContainsString(rawurlencode('Hola Rosa'), $response->getContent());
        $this->assertStringContainsString(rawurlencode('cita de Toby'), $response->getContent());

        // El cliente no ve el botón (es una herramienta del personal).
        $owner = $this->clientUser();
        $own = Appointment::factory()->for($this->petOf($owner))->create();
        $this->actingAs($owner)->get(route('appointments.show', $own))->assertOk()->assertDontSee('wa.me', false);
    }

    public function test_dashboard_offers_vaccination_reminders(): void
    {
        $this->travelTo('2030-03-20 10:00');
        $vaccination = Vaccination::factory()->create(['name' => 'Séxtuple', 'next_dose_at' => '2030-03-25']);
        $vaccination->pet->client->update(['phone' => '912345678']);

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('https://wa.me/51912345678?text=', false)
            ->assertSee(rawurlencode('Séxtuple'), false);
    }

    public function test_prescription_can_be_sent_by_whatsapp(): void
    {
        $record = MedicalRecord::factory()->create();
        $record->pet->client->update(['phone' => '+51 999 111 222']);
        Prescription::factory()->withItems(1)->for($record)->create(['instructions' => 'Reposo']);

        $html = $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('medical-records.show', $record))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('https://wa.me/51999111222?text=', $html);
        $this->assertStringContainsString(rawurlencode('Medicamento 1: 1 tableta'), $html);
    }

    public function test_no_button_when_phone_is_invalid(): void
    {
        $client = Client::factory()->create(['phone' => '12']);
        $appointment = Appointment::factory()->for(Pet::factory()->for($client))->create();

        $this->actingAs($this->userWithRole(UserRole::Receptionist))
            ->get(route('appointments.show', $appointment))
            ->assertOk()
            ->assertDontSee('wa.me', false);
    }
}
