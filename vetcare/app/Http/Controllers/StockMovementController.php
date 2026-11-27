<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockMovementRequest;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class StockMovementController extends Controller
{
    public function store(StockMovementRequest $request, Product $product, StockService $stock): RedirectResponse
    {
        Gate::authorize('moveStock', $product);

        $batch = $request->filled('new_batch_number')
            ? $stock->findOrCreateBatch($product, $request->string('new_batch_number'), $request->date('new_batch_expires_at'))
            : ProductBatch::find($request->integer('product_batch_id'));

        $movement = $stock->record(
            $product,
            $request->movementType(),
            (float) $request->input('quantity'),
            $request->string('reason'),
            $request->user(),
            $batch,
        );

        return back()->with('success', "{$movement->type->label()} registrada. Stock actual: {$product->stock()} {$product->unit}.");
    }
}
