<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ReturnWorkflowService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class WarehouseController extends Controller
{
    public function dashboard(): View
    {
        return view('roles.warehouse.dashboard', [
            'productCount' => Product::count(),
            'pendingCount' => Order::where('status', 'pending')->count(),
            'lowStockCount' => Product::where('stock', '<=', 5)->count(),
        ]);
    }

    public function allOrders(): View
    {
        return view('roles.warehouse.orders.index', [
            'title' => 'All Warehouse Orders',
            'orders' => Order::with(['customer', 'shipment.deliveryAgent'])->latest()->get(),
        ]);
    }

    public function products(): View
    {
        return view('roles.warehouse.products.index', [
            'products' => Product::with(['category', 'inventory'])->latest()->get(),
        ]);
    }

    public function categories(): View
    {
        return view('roles.warehouse.categories.index', [
            'categories' => Category::latest()->get(),
            'editingCategory' => null,
        ]);
    }

    public function editCategory(int $id): View
    {
        return view('roles.warehouse.categories.index', [
            'categories' => Category::latest()->get(),
            'editingCategory' => Category::findOrFail($id),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $imageUrl = $request->hasFile('image')
                ? $request->file('image')->getClientOriginalName()
                : null;


            Category::create([
                'name' => $validated['name'],
                'slug' => $this->generateUniqueCategorySlug($validated['name']),
                'description' => $validated['description'] ?? null,
                'image_url' => $imageUrl,
                'is_active' => $request->boolean('is_active', true),
            ]);

            return redirect()->route('warehouse.categories')->with('status', 'Category added successfully.');
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors(['form' => $this->formatExceptionMessage($exception)]);
        }
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $imageUrl = $category->image_url;

            if ($request->hasFile('image')) {
                $this->deleteStoredCategoryImage($category->image_url);
                $imageUrl = $request->file('image')->getClientOriginalName();
            }

            $category->update([
                'name' => $validated['name'],
                'slug' => $category->name === $validated['name']
                    ? $category->slug
                    : $this->generateUniqueCategorySlug($validated['name']),
                'description' => $validated['description'] ?? null,
                'image_url' => $imageUrl,
                'is_active' => $request->boolean('is_active'),
            ]);

            return redirect()->route('warehouse.categories')->with('status', 'Category updated successfully.');
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors(['form' => $this->formatExceptionMessage($exception)]);
        }
    }

    public function deleteCategory(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $this->deleteStoredCategoryImage($category->image_url);
        $category->delete();

        return back()->with('status', 'Category deleted successfully.');
    }

    public function createProduct(): View
    {
        return view('roles.warehouse.products.form', [
            'product' => null,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:oms_products,sku'],
            'category_id' => ['nullable', 'exists:oms_categories,id'],
            'category_name' => ['nullable', 'string', 'max:255'],
            'category_description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        try {
            $imageUrl = $request->hasFile('image')
                ? $request->file('image')->getClientOriginalName()
                : null;

            DB::transaction(function () use ($validated, $imageUrl): void {
                $categoryId = $this->resolveCategoryId(
                    $validated['category_id'] ?? null,
                    $validated['category_name'] ?? null,
                    $validated['category_description'] ?? null
                );

                $product = Product::create([
                    'name' => $validated['name'],
                    'sku' => $validated['sku'],
                    'category_id' => $categoryId,
                    'price' => $validated['price'],
                    'stock' => $validated['stock'],
                    'description' => $validated['description'] ?? null,
                    'image_url' => $imageUrl,
                    'is_active' => true,
                    'created_by' => auth()->id(),
                ]);

                Inventory::create([
                    'product_id' => $product->id,
                    'available_stock' => $validated['stock'],
                    'reserved_stock' => 0,
                    'updated_by' => auth()->id(),
                ]);
            });

            return redirect()->route('warehouse.products')->with('status', 'Product added successfully.');
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors(['form' => 'Unable to add product. ' . $this->formatExceptionMessage($exception)]);
        }
    }

    public function editProduct(int $id): View
    {
        return view('roles.warehouse.products.form', [
            'product' => Product::with('inventory')->findOrFail($id),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function updateProduct(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:oms_categories,id'],
            'category_name' => ['nullable', 'string', 'max:255'],
            'category_description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $categoryId = $this->resolveCategoryId(
                $validated['category_id'] ?? null,
                $validated['category_name'] ?? null,
                $validated['category_description'] ?? null
            );

            $imageUrl = $product->image_url;

            if ($request->hasFile('image')) {
                $imageUrl = $request->file('image')->getClientOriginalName();
            }

            $product->update([
                'name' => $validated['name'],
                'category_id' => $categoryId,
                'price' => $validated['price'],
                'description' => $validated['description'] ?? null,
                'image_url' => $imageUrl,
                'is_active' => $request->boolean('is_active'),
            ]);

            return redirect()->route('warehouse.products')->with('status', 'Product updated successfully.');
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors(['form' => 'Unable to update product. ' . $this->formatExceptionMessage($exception)]);
        }
    }

    public function deleteProduct(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);

        $this->deleteStoredProductImage($product->image_url);
        $product->delete();

        return back()->with('status', 'Product deleted successfully.');
    }

    public function inventory(Request $request): View
    {
        return view('roles.warehouse.inventory.index', [
            'products' => Product::with(['category', 'inventory'])->orderBy('name')->get(),
            'selectedProductId' => $request->integer('product') ?: null,
        ]);
    }

    public function inventoryProduct(int $productId): RedirectResponse
    {
        Product::findOrFail($productId);

        return redirect()->to(route('warehouse.inventory', ['product' => $productId]) . '#product-' . $productId);
    }

    public function updateInventory(Request $request, int $productId): RedirectResponse
    {
        $validated = $request->validate([
            'stock_action' => ['required', 'in:set,increase,decrease'],
            'stock_amount' => ['required', 'integer', 'min:0'],
        ]);

        $inventory = Inventory::where('product_id', $productId)->firstOrFail();
        $currentStock = $inventory->available_stock;
        $newStock = match ($validated['stock_action']) {
            'set' => $validated['stock_amount'],
            'increase' => $currentStock + $validated['stock_amount'],
            'decrease' => $currentStock - $validated['stock_amount'],
        };

        if ($newStock < 0) {
            return back()->withErrors(['stock_amount' => 'You cannot reduce stock below zero.']);
        }

        $inventory->update([
            'available_stock' => $newStock,
            'updated_by' => auth()->id(),
        ]);

        return back()->with('status', 'Inventory updated.');
    }

    public function lowStock(): View
    {
        return view('roles.warehouse.inventory.low-stock', [
            'products' => Product::with('inventory')
                ->where('stock', '<=', 5)
                ->orderBy('stock')
                ->get(),
        ]);
    }

    public function pendingOrders(): View
    {
        return view('roles.warehouse.orders.index', [
            'title' => 'Pending Orders',
            'orders' => Order::with(['customer', 'shipment.deliveryAgent'])
                ->where('status', 'pending')
                ->latest()
                ->get(),
        ]);
    }

    public function confirmedOrders(): View
    {
        return view('roles.warehouse.orders.index', [
            'title' => 'Confirmed Orders',
            'orders' => Order::with(['customer', 'shipment.deliveryAgent'])
                ->whereIn('status', ['confirmed', 'packed', 'assigned', 'out_for_delivery'])
                ->latest()
                ->get(),
        ]);
    }

    public function confirmOrder(int $orderId, NotificationService $notificationService): RedirectResponse
    {
        $order = Order::with('items')->findOrFail($orderId);

        if ($order->status !== 'pending') {
            return back()->withErrors(['order' => 'Only pending orders can be confirmed.']);
        }

        $order->updateStatus('confirmed');

        foreach ($order->items as $item) {
            $inventory = Inventory::where('product_id', $item->product_id)->firstOrFail();
            $inventory->confirmStockReduction($item->quantity);
        }

        $notificationService->notifyOrderConfirmed($order, auth()->id());

        return back()->with('status', 'Order confirmed.');
    }

    public function packOrder(int $orderId, NotificationService $notificationService): RedirectResponse
    {
        $order = Order::with('shipment')->findOrFail($orderId);

        if ($order->status !== 'confirmed') {
            return back()->withErrors(['order' => 'Only confirmed orders can be packed.']);
        }

        $shipment = $order->shipment ?: Shipment::create([
            'order_id' => $order->id,
            'status' => 'packed',
            'tracking_number' => 'TRK' . Str::upper(Str::random(10)),
        ]);

        if ($shipment->status !== 'packed') {
            $shipment->update(['status' => 'packed']);
        }

        $order->update([
            'status' => 'packed',
            'packed_at' => now(),
        ]);

        $notificationService->notifyOrderPacked($order, auth()->id());

        return back()->with('status', 'Order packed and ready for delivery assignment.');
    }

    public function undoPackOrder(int $orderId): RedirectResponse
    {
        $order = Order::with('shipment')->findOrFail($orderId);

        if ($order->status !== 'packed') {
            return back()->withErrors(['order' => 'Only packed orders can be unpacked.']);
        }

        if ($order->shipment && in_array($order->shipment->status, ['assigned', 'shipped', 'out_for_delivery', 'delivered'], true)) {
            return back()->withErrors(['order' => 'Packed orders with shipment activity cannot be unpacked.']);
        }

        $order->update([
            'status' => 'confirmed',
            'packed_at' => null,
        ]);

        if ($order->shipment && $order->shipment->status === 'packed') {
            $order->shipment->delete();
        }

        return back()->with('status', 'Packing has been undone.');
    }

    public function assignDeliveryAgent(Request $request, int $orderId, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_agent_id' => ['required', 'exists:users,id'],
        ]);

        $order = Order::with('shipment')->findOrFail($orderId);
        $agent = User::where('role', 'delivery_agent')->findOrFail($validated['delivery_agent_id']);

        $isBusy = $agent->shipmentsAsAgent()
            ->whereIn('status', ['assigned', 'out_for_delivery'])
            ->when($order->shipment, fn($query) => $query->where('id', '!=', $order->shipment->id))
            ->exists();

        if ($isBusy) {
            return back()->withErrors(['delivery_agent_id' => 'That delivery agent is already handling another active delivery.']);
        }

        if ($order->status === 'delivered') {
            return back()->withErrors(['order' => 'Delivered orders are final and cannot be reassigned.']);
        }

        $shipment = $order->shipment ?: Shipment::create([
            'order_id' => $order->id,
            'status' => 'packed',
            'tracking_number' => 'TRK' . Str::upper(Str::random(10)),
        ]);

        $shipment->update([
            'delivery_agent_id' => $agent->id,
            'shipping_manager_id' => auth()->id(),
        ]);
        $shipment->updateShipmentStatus('assigned', auth()->id());

        $order->updateStatus('assigned');
        $notificationService->notifyDeliveryAssigned($order, $shipment, $agent, auth()->id());

        return back()->with('status', 'Delivery agent assigned successfully.');
    }

    public function orderDetails(int $id): View
    {
        $order = Order::with(['customer', 'items.product', 'shipment.deliveryAgent', 'shipment.logs.updater'])->findOrFail($id);

        return view('roles.warehouse.orders.show', [
            'order' => $order,
            'availableAgents' => $this->availableDeliveryAgents($order->shipment?->delivery_agent_id),
        ]);
    }

    public function returns(): View
    {
        return view('roles.warehouse.returns.index', [
            'returns' => ReturnRequest::with(['order.customer', 'assignedDeliveryAgent', 'pickupAgent', 'refundProcessor', 'handler'])
                ->latest()
                ->get(),
        ]);
    }

    public function returnDetails(int $id): View
    {
        $return = ReturnRequest::with([
            'order.customer',
            'order.items.product',
            'order.payment',
            'assignedDeliveryAgent',
            'pickupAgent',
            'refundProcessor',
            'handler',
            'chat.messages.sender',
        ])->findOrFail($id);

        return view('roles.warehouse.returns.show', [
            'return' => $return,
            'availableAgents' => $this->availableDeliveryAgents($return->assigned_delivery_agent_id),
        ]);
    }

    public function assignReturnAgent(Request $request, int $id, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_agent_id' => ['required', 'exists:users,id'],
        ]);

        $return = ReturnRequest::findOrFail($id);
        $agent = User::where('role', 'delivery_agent')->findOrFail($validated['delivery_agent_id']);

        try {
            $return = $returnWorkflowService->assignAgent($return, $agent, auth()->id());
        } catch (Throwable $exception) {
            return back()->withErrors(['delivery_agent_id' => $exception->getMessage()]);
        }

        $notificationService->notifyReturnAssigned($return, $agent, auth()->id());

        return back()->with('status', 'Return pickup agent assigned successfully.');
    }

    public function rejectReturn(int $id, ReturnWorkflowService $returnWorkflowService, NotificationService $notificationService): RedirectResponse
    {
        $return = ReturnRequest::findOrFail($id);

        try {
            $return = $returnWorkflowService->reject($return, auth()->id());
        } catch (Throwable $exception) {
            return back()->withErrors(['return' => $exception->getMessage()]);
        }

        $notificationService->notifyReturnRejected($return, auth()->id());

        return back()->with('status', 'Return request rejected.');
    }

    public function toggleReturnActive(Request $request, int $id, ReturnWorkflowService $returnWorkflowService): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $return = ReturnRequest::findOrFail($id);
        $returnWorkflowService->setActiveState($return, (bool) $validated['is_active'], auth()->id());

        return back()->with('status', $validated['is_active'] ? 'Return request enabled.' : 'Return request disabled.');
    }

    private function availableDeliveryAgents(?int $currentAgentId = null): Collection
    {
        return User::where('role', 'delivery_agent')
            ->where(function ($query) use ($currentAgentId) {
                $query->whereDoesntHave('shipmentsAsAgent', function ($shipmentQuery) {
                    $shipmentQuery->whereIn('status', ['assigned', 'out_for_delivery']);
                })->whereDoesntHave('assignedReturns', function ($returnQuery) {
                    $returnQuery->whereIn('status', ['pickup_assigned', 'picked_up']);
                });

                if ($currentAgentId) {
                    $query->orWhere('id', $currentAgentId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function resolveCategoryId(?string $categoryId, ?string $categoryName, ?string $categoryDescription): ?int
    {
        if ($categoryId) {
            return (int) $categoryId;
        }

        if (!$categoryName) {
            return null;
        }

        $existingCategory = Category::whereRaw('LOWER(name) = ?', [Str::lower($categoryName)])->first();

        if ($existingCategory) {
            return $existingCategory->id;
        }

        $category = Category::create([
            'name' => $categoryName,
            'slug' => $this->generateUniqueCategorySlug($categoryName),
            'description' => $categoryDescription,
            'is_active' => true,
        ]);

        return $category->id;
    }

    private function generateUniqueCategorySlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'category';
        $counter = 1;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $baseSlug !== '' ? "{$baseSlug}-{$counter}" : "category-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatExceptionMessage(Throwable $exception): string
    {
        if ($exception instanceof QueryException) {
            return $exception->getMessage();
        }

        return $exception->getMessage() ?: 'Please check your data and try again.';
    }

    private function deleteStoredProductImage(?string $imageUrl): void
    {
        if (!$imageUrl || !str_contains($imageUrl, '/storage/products/')) {
            return;
        }

        $relativePath = Str::after($imageUrl, '/storage/');

        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }

    private function deleteStoredCategoryImage(?string $imageUrl): void
    {
        if (!$imageUrl || !str_contains($imageUrl, '/storage/categories/')) {
            return;
        }

        $relativePath = Str::after($imageUrl, '/storage/');

        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
