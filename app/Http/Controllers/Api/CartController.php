<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cart = CartItem::with('product.inventory')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json($cart);
    }

    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:oms_products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $inventory = Inventory::where('product_id', $validated['product_id'])->first();

        $availableStock = $inventory?->available_stock ?? $product->stock;

        if ($availableStock < 1) {
            return response()->json(['error' => 'This product is out of stock'], 422);
        }

        $existing = CartItem::where('user_id', $request->user()->id)
            ->where('product_id', $validated['product_id'])
            ->first();

        $requestedQuantity = $validated['quantity'] + ($existing?->quantity ?? 0);

        if ($availableStock < $requestedQuantity) {
            return response()->json(['error' => 'Insufficient stock'], 400);
        }

        $cartItem = CartItem::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'product_id' => $validated['product_id'],
            ],
            ['quantity' => $requestedQuantity]
        );

        return response()->json($cartItem->load('product'), 201);
    }

    public function remove(Request $request, int $id): JsonResponse
    {
        $cartItem = CartItem::where('user_id', $request->user()->id)->findOrFail($id);
        $cartItem->delete();

        return response()->json(['message' => 'Item removed from cart']);
    }
}
