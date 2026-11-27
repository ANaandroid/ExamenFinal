<?php

namespace Tests\Feature;

use App\Contracts\TaxDocumentGateway;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CashSession;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\ChargeService;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BillingTest extends TestCase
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

    private function openCash(float $amount = 100): void
    {
        $this->actingAs($this->cashier)->post(route('cash.open'), ['opening_amount' => $amount])->assertSessionHasNoErrors();
    }

    /** Cita atendida por su veterinario (genera el cargo automáticamente). */
    private function completedAppointment(float $price = 80): Appointment
    {
        $vet = $this->veterinarian();
        $appointment = Appointment::factory()->for($vet)->create(['price' => $price]);
        $this->actingAs($vet->user)->post(route('medical-records.store', $appointment), ['reason' => 'Control'])->assertSessionHasNoErrors();

        return $appointment->fresh();
    }

    private function invoice(Client $client, array $chargeIds, float $discount = 0)
    {
        return $this->actingAs($this->cashier)->post(route('invoices.store'), [
            'client_id' => $client->id, 'charge_ids' => $chargeIds, 'discount' => $discount,
        ]);
    }

    public function test_completed_appointment_creates_one_pending_charge_with_frozen_price(): void
    {
        $appointment = $this->completedAppointment(80);
        $appointment->service->update(['price' => 999]); // el precio cambió después

        $charge = Charge::sole();
        $this->assertSame('80.00', $charge->total);
        $this->assertTrue($charge->isPending());
        $this->assertSame($appointment->pet->client_id, $charge->client_id);

        app(ChargeService::class)->chargeAppointment($appointment);
        $this->assertSame(1, Charge::count());

        $this->actingAs($this->cashier)->get(route('charges.index'))->assertOk()->assertSee($appointment->pet->client->full_name);
    }

    public function test_charges_are_grouped_into_correlative_invoices_with_discount(): void
    {
        $first = $this->completedAppointment(80);
        $client = $first->pet->client;
        $charge = Charge::sole();
        $product = $this->product(10);
        $this->actingAs($this->cashier)->post(route('charges.store', $client), ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $productCharge = Charge::latest('id')->first();

        $this->assertSame(8.0, $product->stock()); // la venta descuenta stock al agregarse

        $this->invoice($client, [$charge->id, $productCharge->id], 15)->assertRedirect();
        $invoice = Invoice::sole();

        $this->assertSame('T001-00000001', $invoice->code());
        $this->assertSame(['100.00', '15.00', '85.00'], [$invoice->subtotal, $invoice->discount, $invoice->total]);
        $this->assertSame(2, $invoice->items()->count());
        $this->assertFalse($charge->fresh()->isPending());

        // El mismo cargo no se puede facturar dos veces.
        $this->invoice($client, [$charge->id])->assertSessionHasErrors('charge_ids');

        $other = Charge::create(['client_id' => $client->id, 'description' => 'Extra', 'quantity' => 1, 'unit_price' => 5, 'total' => 5]);
        $this->invoice($client, [$other->id])->assertRedirect();
        $this->assertSame(2, Invoice::latest('id')->first()->number);
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $appointment = $this->completedAppointment(50);

        $this->invoice($appointment->pet->client, [Charge::sole()->id], 60)->assertSessionHasErrors('discount');
        $this->assertSame(0, Invoice::count());
    }

    public function test_partial_and_full_payments_require_an_open_cash_session(): void
    {
        $appointment = $this->completedAppointment(80);
        $this->invoice($appointment->pet->client, [Charge::sole()->id]);
        $invoice = Invoice::sole();
        $pay = fn (float $amount, PaymentMethod $method = PaymentMethod::Cash) => $this->actingAs($this->cashier)
            ->post(route('invoices.payments.store', $invoice), ['method' => $method->value, 'amount' => $amount]);

        $pay(30)->assertSessionHasErrors('amount'); // caja cerrada
        $this->openCash();

        $pay(30)->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Partial, $invoice->fresh()->status());

        $pay(60, PaymentMethod::Wallet)->assertSessionHasErrors('amount'); // más que el saldo
        $pay(50, PaymentMethod::Wallet)->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status());

        $pay(1)->assertForbidden(); // ya no tiene saldo
    }

    public function test_counter_sale_without_appointment(): void
    {
        $product = $this->product(5, ['sale_price' => 12.5]);
        $this->openCash();

        $this->actingAs($this->cashier)->get(route('counter-sale.create'))->assertOk();
        $this->actingAs($this->cashier)->post(route('counter-sale.store'), [
            'customer_name' => 'Juan del barrio',
            'lines' => [['product_id' => $product->id, 'quantity' => 2], ['product_id' => '', 'quantity' => 1]],
            'payment_method' => PaymentMethod::Card->value,
            'payment_amount' => 25,
        ])->assertRedirect();

        $invoice = Invoice::sole();
        $this->assertNull($invoice->client_id);
        $this->assertSame('Juan del barrio', $invoice->customer_name);
        $this->assertSame('25.00', $invoice->total);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status());
        $this->assertSame(3.0, $product->stock());
    }

    public function test_counter_sale_without_stock_saves_nothing(): void
    {
        $product = $this->product(1);

        $this->actingAs($this->cashier)->post(route('counter-sale.store'), [
            'lines' => [['product_id' => $product->id, 'quantity' => 3]],
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Charge::count());
        $this->assertSame(1.0, $product->stock());
    }

    public function test_voiding_refunds_payments_returns_stock_and_keeps_the_record(): void
    {
        $product = $this->product(5);
        $this->openCash(100);
        $this->actingAs($this->cashier)->post(route('counter-sale.store'), [
            'lines' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_method' => PaymentMethod::Cash->value,
            'payment_amount' => 20,
        ]);
        $invoice = Invoice::sole();
        $this->assertSame(3.0, $product->stock());

        $this->actingAs($this->cashier)->patch(route('invoices.void', $invoice), ['void_reason' => 'Cliente devolvió'])->assertForbidden();

        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin)->patch(route('invoices.void', $invoice), ['void_reason' => 'Cliente devolvió todo'])->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Voided, $invoice->status());
        $this->assertTrue($invoice->voider->is($admin));
        $this->assertSame(5.0, $product->stock());
        $this->assertSame(['20.00', '-20.00'], Payment::orderBy('id')->pluck('amount')->all());
        $this->assertNotNull(Charge::sole()->cancelled_at);
        $this->assertSame(10000, CashSession::sole()->expectedCashCents()); // vuelve a la apertura

        $this->actingAs($admin)->patch(route('invoices.void', $invoice), ['void_reason' => 'Otra vez'])->assertForbidden();
    }

    public function test_vaccine_charge_does_not_consume_stock_twice(): void
    {
        $vet = $this->veterinarian();
        $vaccine = $this->product(5, ['type' => ProductType::Vaccine, 'sale_price' => 35]);
        $pet = Pet::factory()->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), [
            'type' => 'vacuna', 'name' => 'Antirrábica', 'applied_at' => '2030-03-20', 'product_id' => $vaccine->id,
        ])->assertSessionHasNoErrors();

        $charge = Charge::sole();
        $this->assertSame('35.00', $charge->total);
        $this->assertSame(4.0, $vaccine->stock());

        $this->invoice($pet->client, [$charge->id])->assertRedirect();
        $this->actingAs($this->userWithRole(UserRole::Admin))->patch(route('invoices.void', Invoice::sole()), ['void_reason' => 'Error de cobro']);

        // La vacuna sí se aplicó: anular el cobro no la devuelve al inventario.
        $this->assertSame(4.0, $vaccine->stock());
    }

    public function test_removing_a_pending_product_charge_returns_stock(): void
    {
        $client = Client::factory()->create();
        $product = $this->product(5);
        $this->actingAs($this->cashier)->post(route('charges.store', $client), ['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($this->cashier)->delete(route('charges.destroy', Charge::sole()))->assertRedirect();

        $this->assertSame(0, Charge::count());
        $this->assertSame(5.0, $product->stock());
    }

    public function test_cash_session_close_compares_expected_and_counted_cash(): void
    {
        $this->openCash(100);
        $this->actingAs($this->cashier)->post(route('cash.open'), ['opening_amount' => 50])->assertSessionHasErrors('opening_amount');

        $product = $this->product(10);
        $this->actingAs($this->cashier)->post(route('counter-sale.store'), [
            'lines' => [['product_id' => $product->id, 'quantity' => 3]],
            'payment_method' => PaymentMethod::Cash->value, 'payment_amount' => 30,
        ]);
        $this->actingAs($this->cashier)->post(route('counter-sale.store'), [
            'lines' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => PaymentMethod::Transfer->value, 'payment_amount' => 10,
        ]);

        $session = CashSession::sole();
        $this->actingAs($this->cashier)->get(route('cash.index'))->assertOk()->assertSee('Efectivo esperado');
        $this->actingAs($this->cashier)->patch(route('cash.close', $session), ['counted_amount' => 128])->assertSessionHas('success', 'Caja cerrada. Faltante de S/ 2.00.');

        $session->refresh();
        $this->assertSame(['130.00', '128.00'], [$session->expected_amount, $session->counted_amount]);
        $this->assertSame(-200, $session->differenceCents());
    }

    public function test_only_front_desk_handles_billing_and_pdf_downloads(): void
    {
        $appointment = $this->completedAppointment();
        $this->invoice($appointment->pet->client, [Charge::sole()->id]);
        $invoice = Invoice::sole();

        foreach ([$this->veterinarian()->user, $this->clientUser()] as $user) {
            $this->actingAs($user)->get(route('cash.index'))->assertForbidden();
            $this->actingAs($user)->get(route('invoices.show', $invoice))->assertForbidden();
        }

        $this->actingAs($this->cashier)->get(route('invoices.show', $invoice))->assertOk()->assertSee($invoice->code());
        $response = $this->actingAs($this->cashier)->get(route('invoices.pdf', $invoice));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_tax_document_gateway_is_notified(): void
    {
        $gateway = new class implements TaxDocumentGateway
        {
            public array $calls = [];

            public function issued(Invoice $invoice): void
            {
                $this->calls[] = 'issued:'.$invoice->code();
            }

            public function voided(Invoice $invoice): void
            {
                $this->calls[] = 'voided:'.$invoice->code();
            }
        };
        $this->app->instance(TaxDocumentGateway::class, $gateway);

        $appointment = $this->completedAppointment();
        $this->invoice($appointment->pet->client, [Charge::sole()->id]);
        $this->actingAs($this->userWithRole(UserRole::Admin))->patch(route('invoices.void', Invoice::sole()), ['void_reason' => 'Prueba de anulación']);

        $this->assertSame(['issued:T001-00000001', 'voided:T001-00000001'], $gateway->calls);
    }

    public function test_wallet_number_is_shown_for_payment_when_configured(): void
    {
        config(['vetcare.billing.wallet' => ['number' => '999888777', 'holder' => 'Clínica Demo']]);
        $appointment = $this->completedAppointment();
        $this->invoice($appointment->pet->client, [Charge::sole()->id]);

        $this->actingAs($this->cashier)
            ->get(route('invoices.show', Invoice::sole()))
            ->assertSee('Paga con Yape o Plin')
            ->assertSee('999 888 777')
            ->assertSee('Clínica Demo');

        config(['vetcare.billing.wallet' => ['number' => null, 'holder' => null]]);
        $this->actingAs($this->cashier)->get(route('invoices.show', Invoice::sole()))->assertDontSee('Paga con Yape o Plin');
    }
}
