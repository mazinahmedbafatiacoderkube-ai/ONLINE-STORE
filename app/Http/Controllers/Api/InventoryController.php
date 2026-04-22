<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class InventoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Inventory::with('product')->get());
    }

    public function update(Request $request, int $productId): JsonResponse
    {
        $validated = $request->validate([
            'stock_action' => ['required', 'in:set,increase,decrease'],
            'stock_amount' => ['required', 'integer', 'min:0'],
        ]);

        $inventory = Inventory::where('product_id', $productId)->firstOrFail();
        $newStock = match ($validated['stock_action']) {
            'set' => $validated['stock_amount'],
            'increase' => $inventory->available_stock + $validated['stock_amount'],
            'decrease' => $inventory->available_stock - $validated['stock_amount'],
        };

        if ($newStock < 0) {
            return response()->json(['error' => 'You cannot reduce stock below zero.'], 422);
        }

        $inventory->update([
            'available_stock' => $newStock,
            'updated_by' => $request->user()->id,
        ]);

        Cache::forget('products_list');

        return response()->json($inventory->fresh('product'));
    }
}
