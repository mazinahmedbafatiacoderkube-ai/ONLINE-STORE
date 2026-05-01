<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DeliveryController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\ReturnChatController;
use App\Http\Controllers\Web\ShippingController;
use App\Http\Controllers\Web\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{id}', [ProductController::class, 'show'])->name('products.show');
Route::get('/products/category/{category}', [ProductController::class, 'byCategory'])->name('products.category');
Route::get('/search', [ProductController::class, 'search'])->name('products.search');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('read');
    });

    Route::post('/returns/{return}/chat', [ReturnChatController::class, 'store'])->name('returns.chat.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('role:user')->group(function () {
        Route::prefix('cart')->name('cart.')->group(function () {
            Route::get('/', [CartController::class, 'index'])->name('index');
            Route::post('/add/{productId}', [CartController::class, 'add'])->name('add');
            Route::put('/update/{itemId}', [CartController::class, 'update'])->name('update');
            Route::delete('/remove/{itemId}', [CartController::class, 'remove'])->name('remove');
            Route::delete('/clear', [CartController::class, 'clear'])->name('clear');
        });

        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/{id}', [OrderController::class, 'show'])->name('show');
            Route::post('/store', [OrderController::class, 'store'])->name('store');
            Route::post('/{orderId}/return', [OrderController::class, 'requestReturn'])->name('return');
        });

        Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/staff', [AdminController::class, 'staffList'])->name('staff');
        Route::get('/staff/create', [AdminController::class, 'createStaff'])->name('staff.create');
        Route::post('/staff', [AdminController::class, 'storeStaff'])->name('staff.store');
        Route::get('/staff/{id}/edit', [AdminController::class, 'editStaff'])->name('staff.edit');
        Route::put('/staff/{id}', [AdminController::class, 'updateStaff'])->name('staff.update');
        Route::delete('/staff/{id}', [AdminController::class, 'deleteStaff'])->name('staff.delete');
        Route::get('/reports/orders', [AdminController::class, 'orderReports'])->name('reports.orders');
        Route::get('/reports/inventory', [AdminController::class, 'inventoryReports'])->name('reports.inventory');
        Route::get('/reports/sales', [AdminController::class, 'salesReports'])->name('reports.sales');
    });

    Route::middleware('role:warehouse_manager,admin')->prefix('warehouse')->name('warehouse.')->group(function () {
        Route::get('/', [WarehouseController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders', [WarehouseController::class, 'allOrders'])->name('orders.index');
        Route::get('/products', [WarehouseController::class, 'products'])->name('products');
        Route::get('/products/create', [WarehouseController::class, 'createProduct'])->name('products.create');
        Route::post('/products', [WarehouseController::class, 'storeProduct'])->name('products.store');
        Route::get('/products/{id}/edit', [WarehouseController::class, 'editProduct'])->name('products.edit');
        Route::put('/products/{id}', [WarehouseController::class, 'updateProduct'])->name('products.update');
        Route::delete('/products/{id}', [WarehouseController::class, 'deleteProduct'])->name('products.delete');
        Route::get('/categories', [WarehouseController::class, 'categories'])->name('categories');
        Route::get('/categories/{id}/edit', [WarehouseController::class, 'editCategory'])->name('categories.edit');
        Route::post('/categories', [WarehouseController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{id}', [WarehouseController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{id}', [WarehouseController::class, 'deleteCategory'])->name('categories.delete');
        Route::get('/inventory/low-stock', [WarehouseController::class, 'lowStock'])->name('inventory.low-stock');
        Route::get('/inventory', [WarehouseController::class, 'inventory'])->name('inventory');
        Route::get('/inventory/{productId}', [WarehouseController::class, 'inventoryProduct'])->name('inventory.product');
        Route::put('/inventory/{productId}', [WarehouseController::class, 'updateInventory'])->name('inventory.update');
        Route::get('/orders/pending', [WarehouseController::class, 'pendingOrders'])->name('orders.pending');
        Route::get('/orders/confirmed', [WarehouseController::class, 'confirmedOrders'])->name('orders.confirmed');
        Route::put('/orders/{orderId}/confirm', [WarehouseController::class, 'confirmOrder'])->name('orders.confirm');
        Route::put('/orders/{orderId}/pack', [WarehouseController::class, 'packOrder'])->name('orders.pack');
        Route::put('/orders/{orderId}/undo-pack', [WarehouseController::class, 'undoPackOrder'])->name('orders.undo-pack');
        Route::put('/orders/{orderId}/assign-agent', [WarehouseController::class, 'assignDeliveryAgent'])->name('orders.assign-agent');
        Route::get('/orders/{id}', [WarehouseController::class, 'orderDetails'])->name('orders.details');
        Route::get('/returns', [WarehouseController::class, 'returns'])->name('returns');
        Route::get('/returns/{id}', [WarehouseController::class, 'returnDetails'])->name('returns.details');
        Route::put('/returns/{id}/assign-agent', [WarehouseController::class, 'assignReturnAgent'])->name('returns.assign-agent');
        Route::put('/returns/{id}/reject', [WarehouseController::class, 'rejectReturn'])->name('returns.reject');
        Route::put('/returns/{id}/toggle-active', [WarehouseController::class, 'toggleReturnActive'])->name('returns.toggle-active');
    });

    Route::middleware('role:shipping_manager,admin')->prefix('shipping')->name('shipping.')->group(function () {
        Route::get('/', [ShippingController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders/packed', [ShippingController::class, 'packedOrders'])->name('orders.packed');
        Route::get('/orders/shipped', [ShippingController::class, 'shippedOrders'])->name('orders.shipped');
        Route::put('/orders/{orderId}/ship', [ShippingController::class, 'markAsShipped'])->name('orders.ship');
        Route::get('/shipments', [ShippingController::class, 'shipments'])->name('shipments');
        Route::get('/shipments/{id}', [ShippingController::class, 'shipmentDetails'])->name('shipments.details');
        Route::post('/shipments/{shipmentId}/assign-agent', [ShippingController::class, 'assignAgent'])->name('assign-agent');
        Route::get('/delivery-agents', [ShippingController::class, 'deliveryAgents'])->name('delivery-agents');
        Route::get('/returns', [ShippingController::class, 'returns'])->name('returns');
        Route::get('/returns/{id}', [ShippingController::class, 'returnDetails'])->name('returns.details');
        Route::put('/returns/{id}/approve', [ShippingController::class, 'approveReturn'])->name('returns.approve');
        Route::put('/returns/{id}/reject', [ShippingController::class, 'rejectReturn'])->name('returns.reject');
        Route::put('/returns/{id}/complete', [ShippingController::class, 'completeReturn'])->name('returns.complete');
    });

    Route::middleware('role:delivery_agent,admin')->prefix('delivery')->name('delivery.')->group(function () {
        Route::get('/', [DeliveryController::class, 'dashboard'])->name('dashboard');
        Route::get('/assigned', [DeliveryController::class, 'assignedDeliveries'])->name('assigned');
        Route::get('/in-progress', [DeliveryController::class, 'inProgressDeliveries'])->name('in-progress');
        Route::get('/completed', [DeliveryController::class, 'completedDeliveries'])->name('completed');
        Route::get('/shipment/{id}', [DeliveryController::class, 'shipmentDetails'])->name('shipment.details');
        Route::put('/shipment/{shipmentId}/out-for-delivery', [DeliveryController::class, 'markOutForDelivery'])->name('out-for-delivery');
        Route::put('/shipment/{shipmentId}/delivered', [DeliveryController::class, 'markDelivered'])->name('delivered');
        Route::put('/shipment/{shipmentId}/failed', [DeliveryController::class, 'markFailed'])->name('failed');
        Route::get('/shipment/{id}/customer-details', [DeliveryController::class, 'getCustomerDetails'])->name('customer-details');
        Route::get('/returns', [DeliveryController::class, 'returns'])->name('returns');
        Route::get('/returns/{id}', [DeliveryController::class, 'returnDetails'])->name('returns.details');
        Route::put('/returns/{id}/picked-up', [DeliveryController::class, 'markReturnPickedUp'])->name('returns.picked-up');
        Route::put('/returns/{id}/delivered-to-warehouse', [DeliveryController::class, 'markReturnDeliveredToWarehouse'])->name('returns.delivered-to-warehouse');
        Route::put('/returns/{id}/complete-refund', [DeliveryController::class, 'completeRefund'])->name('returns.complete-refund');
    });
});

require __DIR__.'/auth.php';
