<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $products = Product::query()
            ->withStock()
            ->search($request->input('search'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->enum('type', ProductType::class)))
            ->when($request->boolean('low_stock'), fn ($q) => $q->active()->lowStock())
            ->orderByDesc('active')
            ->orderBy('name')
            ->paginate(config('vetcare.per_page.products'))
            ->withQueryString();

        return view('inventory.index', compact('products'));
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('inventory.create', ['product' => new Product(['unit' => 'unidad'])]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $product = Product::create($request->validated());

        return to_route('products.show', $product)->with('success', 'Producto creado. Registra su primera entrada de stock.');
    }

    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        return view('inventory.show', [
            'product' => $product,
            'stock' => $product->stock(),
            'batches' => $product->batches()->withStock()->orderBy('expires_at')->get(),
            'movements' => $product->movements()->with(['user', 'batch'])->latest('id')->paginate(config('vetcare.per_page.movements')),
        ]);
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('inventory.edit', compact('product'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update($request->validated());

        return to_route('products.show', $product)->with('success', 'Producto actualizado.');
    }
}
