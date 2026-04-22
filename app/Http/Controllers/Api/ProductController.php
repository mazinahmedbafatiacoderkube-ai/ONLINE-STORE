<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Cache::remember('products_list', 3600, fn () => Product::with('inventory')->latest()->get());

        return response()->json($products);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:oms_products,sku'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'description' => $validated['description'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'available_stock' => $validated['stock'],
            'reserved_stock' => 0,
            'updated_by' => $request->user()->id,
        ]);

        Cache::forget('products_list');

        return response()->json($product->load('inventory'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'category_id' => ['sometimes', 'nullable', 'exists:oms_categories,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product->update($validated);
        Cache::forget('products_list');

        return response()->json($product->fresh('inventory'));
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->delete();

        Cache::forget('products_list');

        return response()->json(['message' => 'Product deleted']);
    }
}
