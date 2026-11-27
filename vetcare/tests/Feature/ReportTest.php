<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PetSpecies;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Services\Billing\CashRegisterService;
use App\Services\Billing\ChargeService;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PaymentService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private ?User $cashier = null;

    protected function setUp(): void
    {
        parent::setUp();

        $bath = Service::factory()->create(['name' => 'Baño']);
        $consult = Service::factory()->create(['name' => 'Consulta']);
        $dog = Pet::factory()->create(['species' => PetSpecies::Dog]);
        $cat = Pet::factory()->create(['species' => PetSpecies::Cat]);

        $make = fn (string $at, Service $service, Pet $pet, AppointmentStatus $status, float $price) => Appointment::factory()
            ->for($service)->for($pet)->status($status)
            ->create(['starts_at' => $at, 'ends_at' => $at, 'price' => $price]);

        $this->bill($make('2030-04-10 10:00', $consult, $dog, AppointmentStatus::Completed, 80));
        $this->bill($make('2030-04-20 10:00', $consult, $cat, AppointmentStatus::Completed, 70));
        $this->bill($make('2030-06-01 10:00', $bath, $dog, AppointmentStatus::Completed, 40));
        $make('2030-06-02 10:00', $bath, $dog, AppointmentStatus::Cancelled, 40);
        $this->bill($make('2029-01-01 10:00', $consult, $dog, AppointmentStatus::Completed, 999)); // fuera del rango

        // Un cobro anulado no cuenta como ingreso.
        $voided = $this->bill($make('2030-06-03 10:00', $bath, $cat, AppointmentStatus::Completed, 40));
        app(InvoiceService::class)->void($voided, 'Error de cobro', $this->cashier);

        $this->travelTo('2030-06-15 10:00');
    }

    /** Cobra la cita completa el mismo día de la atención (cargo → comprobante → pago). */
    private function bill(Appointment $appointment): Invoice
    {
        $this->travelTo($appointment->starts_at);
        $this->cashier ??= $this->userWithRole(UserRole::Receptionist);
        app(CashRegisterService::class)->current() ?? app(CashRegisterService::class)->open(0, $this->cashier);

        $charge = app(ChargeService::class)->chargeAppointment($appointment);
        $invoice = app(InvoiceService::class)->issueFromCharges($appointment->pet->client, [$charge->id], 0, $this->cashier);
        app(PaymentService::class)->register($invoice, PaymentMethod::Cash, Money::toCents($invoice->total), $this->cashier);

        return $invoice;
    }

    public function test_only_admin_sees_reports(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Receptionist))->get(route('reports.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Receptionist))->get(route('reports.export', 'ingresos'))->assertForbidden();

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Ingresos cobrados por mes')
            ->assertViewHas('reports', function ($reports) {
                $income = collect($reports['ingresos'])->keyBy(0);

                return count($reports['ingresos']) === 12      // últimos 12 meses, con ceros
                    && $income['2030-04'][1] === 150.0
                    && $income['2030-05'][1] === 0.0
                    && $income['2030-06'][1] === 40.0;
            });
    }

    public function test_reports_respect_the_date_range(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('reports.index', ['from' => '2030-06-01', 'to' => '2030-06-30']))
            ->assertOk()
            ->assertViewHas('reports', function ($reports) {
                $status = collect($reports['citas-por-estado'])->pluck(1, 0);

                // Junio: 40 cobrados; el comprobante anulado suma +40 y −40 (pagos: 2, neto 40).
                return $reports['ingresos'] === [['2030-06', 40.0, 2]]
                    && $status['Atendida'] === 2
                    && $status['Cancelada'] === 1
                    && $reports['servicios'] === [['Baño', 2, 40.0]] // la cancelada no cuenta; lo anulado no se factura
                    && collect($reports['especies'])->pluck(1, 0)->all() === ['Perro' => 1, 'Gato' => 1];
            });
    }

    public function test_species_count_distinct_pets(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('reports.index', ['from' => '2030-04-01', 'to' => '2030-06-30']))
            ->assertViewHas('reports', fn ($reports) => collect($reports['especies'])->pluck(1, 0)->all() === ['Perro' => 1, 'Gato' => 1]);
    }

    public function test_invalid_range_is_rejected(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('reports.index', ['from' => '2030-06-30', 'to' => '2030-06-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_export_to_csv(): void
    {
        $response = $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('reports.export', ['report' => 'servicios', 'from' => '2030-04-01', 'to' => '2030-06-30']));

        $response->assertOk()->assertDownload('reporte-servicios-2030-04-01-2030-06-30.csv');
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("Servicio,Citas,Facturado\n", $csv);
        $this->assertStringContainsString("Consulta,2,150\n", $csv);
        $this->assertStringContainsString("Baño,2,40\n", $csv);
    }

    public function test_unknown_report_returns_404(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))->get('/reportes/inventado/csv')->assertNotFound();
    }
}
