<?php

use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;

it('shows a validation error instead of 404 when adding a product without inventory', function () {
    $user = User::factory()->create();

    $product = Product::create([
        'name' => 'Desk Lamp',
        'sku' => 'LAMP-001',
        'price' => 2499.00,
        'description' => 'Warm light desk lamp',
        'is_active' => true,
        'created_by' => $user->id,
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('products.show', ['id' => $product->id]))
        ->post(route('cart.add', ['productId' => $product->id]), [
            'quantity' => 1,
        ]);

    $response
        ->assertRedirect(route('products.show', ['id' => $product->id]))
        ->assertSessionHasErrors('quantity');
});

it('redirects back to the cart when checkout is opened with an empty cart', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('checkout'));

    $response
        ->assertRedirect(route('cart.index'))
        ->assertSessionHasErrors('cart');
});

it('allows checkout when the cart has at least one item', function () {
    $user = User::factory()->create();

    $product = Product::create([
        'name' => 'Office Chair',
        'sku' => 'CHAIR-001',
        'price' => 12500.00,
        'description' => 'Ergonomic office chair',
        'is_active' => true,
        'created_by' => $user->id,
    ]);

    Inventory::create([
        'product_id' => $product->id,
        'available_stock' => 5,
        'reserved_stock' => 0,
        'updated_by' => $user->id,
    ]);

    $this
        ->actingAs($user)
        ->post(route('cart.add', ['productId' => $product->id]), [
            'quantity' => 1,
        ])
        ->assertRedirect(route('cart.index'));

    $this
        ->actingAs($user)
        ->get(route('checkout'))
        ->assertOk()
        ->assertSee('Checkout');
});
