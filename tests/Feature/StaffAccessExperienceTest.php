<?php

use App\Models\User;

it('redirects warehouse staff away from customer cart pages', function () {
    $warehouseManager = User::factory()->create([
        'role' => 'warehouse_manager',
    ]);

    $response = $this
        ->actingAs($warehouseManager)
        ->get(route('cart.index'));

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('access');
});

it('shows the store shortcut only for customer dashboards', function () {
    $customer = User::factory()->create([
        'role' => 'user',
    ]);

    $this
        ->actingAs($customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Browse store');

    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Browse store');
});
