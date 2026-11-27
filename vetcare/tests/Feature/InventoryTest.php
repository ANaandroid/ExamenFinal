<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Pet;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $receptionist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-03-20 10:00');
        $this->receptionist = $this->userWithRole(UserRole::Receptionist);
    }

    private function move(Product $product, StockMovementType $type, float $quantity, array $extra = [])
    {
        return $this->actingAs($this->receptionist)->post(route('products.movements.store', $product), [
            'type' => $type->value,
            'quantity' => $quantity,
            'reason' => 'Prueba',
            ...$extra,
        ]);
    }

    public function test_front_desk_creates_products_and_veterinarian_only_views(): void
    {
        $vet = $this->veterinarian()->user;
        $data = ['name' => 'Meloxicam', 'type' => ProductType::Medication->value, 'unit' => 'tableta', 'sale_price' => 2.5, 'min_stock' => 10, 'active' => 1];

        $this->actingAs($vet)->post(route('products.store'), $data)->assertForbidden();
        $this->actingAs($this->receptionist)->post(route('products.store'), $data)->assertRedirect();

        $product = Product::sole();
        $this->actingAs($vet)->get(route('products.index'))->assertOk()->assertSee('Meloxicam');
        $this->actingAs($vet)->get(route('products.show', $product))->assertOk()->assertDontSee('Registrar movimiento');
        $this->move($product, StockMovementType::Entry, 5)->assertRedirect();
        $this->actingAs($vet)->post(route('products.movements.store', $product), ['type' => 'entrada', 'quantity' => 5, 'reason' => 'x'])->assertForbidden();
        $this->actingAs($this->clientUser())->get(route('products.index'))->assertForbidden();
    }

    public function test_stock_is_the_sum_of_movements(): void
    {
        $product = Product::factory()->create();

        $this->move($product, StockMovementType::Entry, 20)->assertSessionHasNoErrors();
        $this->move($product, StockMovementType::Exit, 5)->assertSessionHasNoErrors();
        $this->move($product, StockMovementType::Adjustment, -2)->assertSessionHasNoErrors();
        $this->move($product, StockMovementType::Adjustment, 1)->assertSessionHasNoErrors();

        $this->assertSame(14.0, $product->stock());
        $this->assertSame(['20.00', '-5.00', '-2.00', '1.00'], StockMovement::orderBy('id')->pluck('quantity')->all());
        $this->assertTrue(StockMovement::first()->user->is($this->receptionist));
    }

    public function test_exit_cannot_leave_negative_stock(): void
    {
        $product = Product::factory()->create();
        $this->move($product, StockMovementType::Entry, 3);

        $this->move($product, StockMovementType::Exit, 4)->assertSessionHasErrors('quantity');
        $this->move($product, StockMovementType::Adjustment, 0)->assertSessionHasErrors('quantity');
        $this->move($product, StockMovementType::Entry, -1)->assertSessionHasErrors('quantity');

        $this->assertSame(3.0, $product->stock());
    }

    public function test_entries_create_batches_and_batch_stock_is_tracked(): void
    {
        $product = Product::factory()->create();

        $this->move($product, StockMovementType::Entry, 10, ['new_batch_number' => 'L-001', 'new_batch_expires_at' => '2030-04-10'])->assertSessionHasNoErrors();
        $batch = $product->batches()->sole();
        $this->move($product, StockMovementType::Exit, 4, ['product_batch_id' => $batch->id])->assertSessionHasNoErrors();
        $this->move($product, StockMovementType::Exit, 7, ['product_batch_id' => $batch->id])->assertSessionHasErrors('quantity');

        $this->assertSame(6.0, $batch->stock());
        $this->assertSame('2030-04-10', $batch->expires_at->toDateString());
    }

    public function test_dashboard_shows_low_stock_and_expiring_batches(): void
    {
        $low = Product::factory()->create(['name' => 'Gasa BAJO', 'min_stock' => 10]);
        $ok = Product::factory()->create(['name' => 'Jeringa OK', 'min_stock' => 2]);
        $this->move($low, StockMovementType::Entry, 3);
        $this->move($ok, StockMovementType::Entry, 50, ['new_batch_number' => 'VENCE', 'new_batch_expires_at' => '2030-04-01']);

        $this->actingAs($this->receptionist)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Stock bajo')
            ->assertSee('Gasa BAJO')
            ->assertSee('Jeringa OK · VENCE');

        $this->assertSame([$low->id], Product::lowStock()->pluck('id')->all());
    }

    public function test_vaccination_with_product_consumes_stock_once_and_deleting_returns_it(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();
        $vaccine = Product::factory()->type(ProductType::Vaccine)->create();
        $this->move($vaccine, StockMovementType::Entry, 5, ['new_batch_number' => 'VAC-1', 'new_batch_expires_at' => '2031-01-01']);
        $batch = $vaccine->batches()->sole();

        $this->actingAs($vet->user)->get(route('vaccinations.create', $pet))->assertOk()->assertSee($vaccine->name);

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), [
            'type' => 'vacuna', 'name' => 'Antirrábica', 'applied_at' => '2030-03-20',
            'product_id' => $vaccine->id, 'product_batch_id' => $batch->id,
        ])->assertSessionHasNoErrors();

        $vaccination = Vaccination::sole();
        $this->assertSame(4.0, $vaccine->stock());
        $this->assertTrue($vaccination->batch->is($batch));

        // El mismo consumo no descuenta dos veces aunque se vuelva a pedir.
        app(StockService::class)->consume($vaccination, $vaccine, 1, 'Reintento', null, $batch);
        $this->assertSame(4.0, $vaccine->stock());

        $this->actingAs($vet->user)->delete(route('vaccinations.destroy', $vaccination))->assertRedirect();
        $this->assertSame(5.0, $vaccine->stock());

        // Devolver dos veces tampoco suma de más.
        app(StockService::class)->restore($vaccination, 'Reintento', null);
        $this->assertSame(5.0, $vaccine->stock());
    }

    public function test_vaccination_fails_without_stock_and_nothing_is_saved(): void
    {
        $vet = $this->veterinarian();
        $pet = Pet::factory()->create();
        $vaccine = Product::factory()->type(ProductType::Vaccine)->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', $pet), [
            'type' => 'vacuna', 'name' => 'Antirrábica', 'applied_at' => '2030-03-20', 'product_id' => $vaccine->id,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(0, Vaccination::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_retail_products_cannot_be_applied_as_vaccines(): void
    {
        $vet = $this->veterinarian();
        $collar = Product::factory()->type(ProductType::Retail)->create();

        $this->actingAs($vet->user)->post(route('vaccinations.store', Pet::factory()->create()), [
            'type' => 'vacuna', 'name' => 'X', 'applied_at' => '2030-03-20', 'product_id' => $collar->id,
        ])->assertSessionHasErrors('product_id');
    }
}
