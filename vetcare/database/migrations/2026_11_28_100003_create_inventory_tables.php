<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Inventario: productos, lotes y movimientos. El stock NO se guarda en
     * una columna: siempre es la suma de los movimientos.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20); // App\Enums\ProductType
            $table->string('unit', 30); // ej. unidad, tableta, frasco, ml
            $table->decimal('sale_price', 10, 2)->default(0);
            $table->decimal('min_stock', 10, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['type', 'active']);
        });

        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_number', 50);
            $table->date('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'batch_number']);
            $table->index('expires_at');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20); // App\Enums\StockMovementType
            $table->decimal('quantity', 10, 2); // con signo: + entra, - sale
            $table->string('reason');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('source'); // qué lo originó (vacunación, venta...)
            $table->timestamps();

            // Un mismo consumo no puede descontar stock dos veces.
            $table->unique(['source_type', 'source_id', 'type']);
            $table->index(['product_id', 'created_at']);
        });

        Schema::table('vaccinations', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('veterinarian_id')->constrained()->nullOnDelete();
            $table->foreignId('product_batch_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_batch_id');
            $table->dropConstrainedForeignId('product_id');
        });
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('products');
    }
};
