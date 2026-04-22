<?php

use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;

it('redirects product-specific inventory urls to the inventory list', function () {
    $manager = User::factory()->create([
        'role' => 'warehouse_manager',
    ]);

    $product = Product::create([
        'name' => 'Monitor Stand',
        'sku' => 'MON-001',
        'price' => 3499.00,
        'stock' => 12,
        'description' => 'Adjustable monitor stand',
        'is_active' => true,
        'created_by' => $manager->id,
    ]);

    Inventory::create([
        'product_id' => $product->id,
        'available_stock' => 12,
        'reserved_stock' => 0,
        'updated_by' => $manager->id,
    ]);

    $response = $this
        ->actingAs($manager)
        ->get(route('warehouse.inventory.product', ['productId' => $product->id]));

    $response->assertRedirect(route('warehouse.inventory', ['product' => $product->id]).'#product-'.$product->id);
});
