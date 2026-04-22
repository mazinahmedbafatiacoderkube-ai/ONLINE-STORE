<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $items = CartItem::with('product.inventory')
            ->where('user_id', auth()->id())
            ->get();

        $total = $items->sum(fn ($item) => $item->quantity * $item->product->price);

        return view('store.cart.index', compact('items', 'total'));
    }

    public function add(Request $request, int $productId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        Product::findOrFail($productId);

        $inventory = Inventory::where('product_id', $productId)->first();

        if (! $inventory || $inventory->available_stock < 1) {
            return back()
                ->withErrors(['quantity' => 'This product is currently unavailable.'])
                ->withInput();
        }

        $existing = CartItem::where('user_id', auth()->id())->where('product_id', $productId)->first();
        $quantity = ($existing?->quantity ?? 0) + $validated['quantity'];

        if ($inventory->available_stock < $quantity) {
            return back()
                ->withErrors(['quantity' => 'Requested quantity exceeds available stock.'])
                ->withInput();
        }

        CartItem::updateOrCreate(
            ['user_id' => auth()->id(), 'product_id' => $productId],
            ['quantity' => $quantity]
        );

        return redirect()->route('cart.index')->with('status', 'Product added to cart.');
    }

    public function update(Request $request, int $itemId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $item = CartItem::where('user_id', auth()->id())->findOrFail($itemId);
        $inventory = Inventory::where('product_id', $item->product_id)->firstOrFail();

        if ($inventory->available_stock < $validated['quantity']) {
            return back()->withErrors(['quantity' => 'Requested quantity exceeds available stock.']);
        }

        $item->update(['quantity' => $validated['quantity']]);

        return back()->with('status', 'Cart updated.');
    }

    public function remove(int $itemId): RedirectResponse
    {
        CartItem::where('user_id', auth()->id())->findOrFail($itemId)->delete();

        return back()->with('status', 'Item removed from cart.');
    }

    public function clear(): RedirectResponse
    {
        CartItem::where('user_id', auth()->id())->delete();

        return back()->with('status', 'Cart cleared.');
    }
}
