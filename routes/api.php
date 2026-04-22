<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\DeliveryLogController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReturnController;
use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::get('/staff', [AuthController::class, 'getStaff']);
    Route::post('/staff', [AuthController::class, 'createStaff'])->middleware('admin');

    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store'])->middleware('role:warehouse_manager,admin');
    Route::put('/products/{id}', [ProductController::class, 'update'])->middleware('role:warehouse_manager,admin');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->middleware('role:warehouse_manager,admin');

    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::put('/inventory/{productId}', [InventoryController::class, 'update'])->middleware('role:warehouse_manager,admin');

    Route::get('/cart', [CartController::class, 'index'])->middleware('role:user');
    Route::post('/cart/add', [CartController::class, 'add'])->middleware('role:user');
    Route::delete('/cart/{id}', [CartController::class, 'remove'])->middleware('role:user');

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('role:user');
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus'])->middleware('role:warehouse_manager,shipping_manager,admin');

    Route::get('/payments/{orderId}', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store'])->middleware('role:user');

    Route::get('/shipments/{id}', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store'])->middleware('role:shipping_manager,admin');
    Route::put('/shipments/{id}/assign-agent', [ShipmentController::class, 'assignAgent'])->middleware('role:shipping_manager,admin');
    Route::put('/shipments/{id}/status', [ShipmentController::class, 'updateStatus'])->middleware('role:shipping_manager,admin');

    Route::get('/delivery/orders', [DeliveryController::class, 'getDeliveryOrders'])->middleware('role:delivery_agent');
    Route::put('/delivery/{shipmentId}/status', [DeliveryController::class, 'updateStatus'])->middleware('role:delivery_agent');

    Route::get('/shipments/{shipmentId}/logs', [DeliveryLogController::class, 'index']);

    Route::get('/returns', [ReturnController::class, 'index']);
    Route::get('/returns/{id}', [ReturnController::class, 'show']);
    Route::post('/returns', [ReturnController::class, 'store']);
    Route::put('/returns/{id}/assign-agent', [ReturnController::class, 'assignAgent'])->middleware('role:warehouse_manager,shipping_manager,admin');
    Route::put('/returns/{id}/status', [ReturnController::class, 'updateStatus'])->middleware('role:warehouse_manager,shipping_manager,admin,delivery_agent');
});
