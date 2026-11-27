<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CashSession;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Service;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\Billing\CashRegisterService;
use App\Services\Inventory\StockService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

/**
 * Problemas encontrados en la revisión final (dinero, caja, inventario y archivos),
 * cada uno con una prueba que demuestra que quedó corregido.
 */
class ReviewFixesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-03-20 10:00');
        $this->cashier = $this->userWithRole(UserRole::Receptionist);
    }

    private function product(float $stock, array $attributes = []): Product
    {
        $product = Product::factory()->create(['sale_price' => 10, ...$attributes]);
        app(StockService::class)->record($product, StockMovementType::Entry, $stock, 'Inicial', null);

        return $product;
    }

    // --- Caja -----------------------------------------------------------

    public function test_the_database_itself_refuses_a_second_open_cash_session(): void
    {
        $attributes = ['opened_by' => $this->cashier->id, 'opened_at' => now(), 'opening_amount' => 10, 'open_marker' => CashSession::OPEN_MARKER];
        CashSession::create($attributes);

        // Aunque dos personas pasen la comprobación a la vez, el índice único lo impide.
        $this->expectException(UniqueConstraintViolationException::class);
        CashSession::create($attributes);
    }

    public function test_closing_the_cash_session_allows_opening_a_new_one(): void
    {
        $cash = app(CashRegisterService::class);

        $first = $cash->open(10000, $this->cashier);
        $this->assertSame(CashSession::OPEN_MARKER, $first->open_marker);

        $cash->close($first, 10000, $this->cashier);
        $this->assertNull($first->fresh()->open_marker);

        $second = $cash->open(5000, $this->cashier);
        $this->assertTrue($second->isOpen());
        $this->assertSame(2, CashSession::count());
    }

    public function test_payments_attach_to_the_open_session_and_refuse_a_closed_one(): void
    {
        $cash = app(CashRegisterService::class);
        $this->assertNull($cash->lockCurrent());

        $session = $cash->open(0, $this->cashier);
        $this->assertTrue($cash->lockCurrent()->is($session));

        $cash->close($session, 0, $this->cashier);
        $this->assertNull($cash->lockCurrent());
    }

    // --- Cantidades -------------------------------------------------------

    public function test_quantities_accept_at_most_two_decimals(): void
    {
        $product = $this->product(10);
        $client = Pet::factory()->create()->client;

        foreach (['0.004', '1.005', '0', '-1'] as $quantity) {
            $this->actingAs($this->cashier)
                ->post(route('charges.store', $client), ['product_id' => $product->id, 'quantity' => $quantity])
                ->assertSessionHasErrors('quantity');
        }

        $this->actingAs($this->cashier)
            ->post(route('charges.store', $client), ['product_id' => $product->id, 'quantity' => '1.5'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Charge::count());
        $this->assertSame(8.5, $product->stock());
    }

    public function test_counter_sale_and_stock_movements_also_limit_decimals(): void
    {
        $product = $this->product(10);
        app(CashRegisterService::class)->open(0, $this->cashier);

        $this->actingAs($this->cashier)
            ->post(route('counter-sale.store'), ['lines' => [['product_id' => $product->id, 'quantity' => '0.004']]])
            ->assertSessionHasErrors('lines.0.quantity');

        $this->actingAs($this->cashier)
            ->post(route('products.movements.store', $product), ['type' => StockMovementType::Entry->value, 'quantity' => '2.555', 'reason' => 'Compra'])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(10.0, $product->stock());
    }

    // --- Citas sin precio -------------------------------------------------

    public function test_completing_an_appointment_without_price_charges_the_service_price(): void
    {
        $vet = $this->veterinarian();
        $service = Service::factory()->create(['price' => 55]);
        $appointment = Appointment::factory()->for($vet)->for($service)->create(['price' => null]);

        $this->actingAs($vet->user)
            ->post(route('medical-records.store', $appointment), ['reason' => 'Control'])
            ->assertSessionHasNoErrors();

        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);
        $this->assertSame('55.00', Charge::sole()->total);
    }

    // --- Vacunas cobradas -------------------------------------------------

    public function test_a_billed_dose_cannot_be_deleted_and_its_stock_stays_consumed(): void
    {
        $vet = $this->veterinarian();
        $vaccine = $this->product(5, ['type' => ProductType::Vaccine, 'sale_price' => 35]);
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), [
            'type' => 'vacuna', 'name' => 'Antirrábica', 'applied_at' => '2030-03-20', 'product_id' => $vaccine->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->cashier)->post(route('invoices.store'), [
            'client_id' => $pet->client_id, 'charge_ids' => [Charge::sole()->id], 'discount' => 0,
        ])->assertRedirect();

        $this->actingAs($vet->user)
            ->delete(route('vaccinations.destroy', Vaccination::sole()))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Vaccination::count());
        $this->assertSame(4.0, $vaccine->stock()); // la dosis sigue consumida
    }

    public function test_a_dose_with_a_pending_charge_can_still_be_deleted_and_returns_stock(): void
    {
        $vet = $this->veterinarian();
        $vaccine = $this->product(5, ['type' => ProductType::Vaccine, 'sale_price' => 35]);
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), [
            'type' => 'vacuna', 'name' => 'Antirrábica', 'applied_at' => '2030-03-20', 'product_id' => $vaccine->id,
        ]);

        $this->actingAs($vet->user)->delete(route('vaccinations.destroy', Vaccination::sole()))->assertSessionHas('success');

        $this->assertSame(0, Vaccination::count());
        $this->assertSame(0, Charge::count());
        $this->assertSame(5.0, $vaccine->stock());
    }

    // --- Inventario -------------------------------------------------------

    public function test_a_failed_stock_movement_does_not_leave_an_orphan_batch(): void
    {
        $product = $this->product(2);

        $this->actingAs($this->cashier)
            ->post(route('products.movements.store', $product), [
                'type' => StockMovementType::Exit->value, 'quantity' => 5, 'reason' => 'Prueba',
                'new_batch_number' => 'X1', 'new_batch_expires_at' => '2031-01-01',
            ])
            ->assertSessionHasErrors();

        $this->assertSame(0, ProductBatch::where('batch_number', 'X1')->count());
        $this->assertSame(2.0, $product->stock());
    }

    // --- Reportes ---------------------------------------------------------

    public function test_csv_export_neutralizes_spreadsheet_formulas(): void
    {
        $service = Service::factory()->create(['name' => '=HYPERLINK("http://malo.example","clic")']);
        Appointment::factory()->for($service)->status(AppointmentStatus::Completed)
            ->create(['starts_at' => '2030-04-10 10:00', 'ends_at' => '2030-04-10 10:30']);

        $csv = $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('reports.export', ['report' => 'servicios', 'from' => '2030-04-01', 'to' => '2030-04-30']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString("\n=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    // --- Búsqueda de comprobantes ------------------------------------------

    public function test_invoice_search_by_name_or_number_ignores_other_text_as_number(): void
    {
        $product = $this->product(10);
        app(CashRegisterService::class)->open(0, $this->cashier);

        foreach (['Ana Quispe', 'Luis Mamani'] as $name) {
            $this->actingAs($this->cashier)->post(route('counter-sale.store'), [
                'customer_name' => $name, 'lines' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => PaymentMethod::Cash->value, 'payment_amount' => 10,
            ])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, Invoice::count());

        $this->actingAs($this->cashier)->get(route('invoices.index', ['search' => 'Quispe']))
            ->assertOk()->assertSee('Ana Quispe')->assertDontSee('Luis Mamani');

        // Un texto que no es número ya no se convierte en "número 0".
        $this->actingAs($this->cashier)->get(route('invoices.index', ['search' => 'zzz']))
            ->assertOk()->assertDontSee('Ana Quispe')->assertDontSee('Luis Mamani');
    }

    // --- Adjuntos: todo o nada ------------------------------------------------

    public function test_a_failed_upload_leaves_no_orphan_files_and_keeps_the_consultation(): void
    {
        Storage::fake('local');
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create();

        // Simula un fallo al registrar el segundo archivo.
        $count = 0;
        MedicalRecordAttachment::creating(function () use (&$count) {
            if (++$count === 2) {
                throw new RuntimeException('Fallo simulado');
            }
        });

        try {
            $this->actingAs($vet->user)->post(route('medical-records.store', $appointment), [
                'reason' => 'Cojera',
                'attachments' => [
                    UploadedFile::fake()->create('a.pdf', 50, 'application/pdf'),
                    UploadedFile::fake()->create('b.pdf', 50, 'application/pdf'),
                ],
            ])->assertRedirect()->assertSessionHas('error');
        } finally {
            MedicalRecordAttachment::flushEventListeners();
            MedicalRecordAttachment::clearBootedModels();
        }

        $this->assertSame(1, MedicalRecord::count()); // la consulta no se pierde
        $this->assertSame(0, MedicalRecordAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles()); // ni archivos huérfanos
    }
}
