<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('oms_products')) {
            Schema::create('oms_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('oms_categories')->nullOnDelete();
                $table->string('name');
                $table->string('sku')->unique();
                $table->decimal('price', 10, 2);
                $table->unsignedInteger('stock')->default(0);
                $table->text('description')->nullable();
                $table->string('image_url')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->constrained('users');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_inventories')) {
            Schema::create('oms_inventories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('oms_products')->cascadeOnDelete();
                $table->integer('available_stock')->default(0);
                $table->integer('reserved_stock')->default(0);
                $table->foreignId('updated_by')->constrained('users');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_orders')) {
            Schema::create('oms_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('users');
                $table->string('status')->default('pending');
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->string('shipping_address')->nullable();
                $table->string('phone')->nullable();
                $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_order_items')) {
            Schema::create('oms_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('oms_orders')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('oms_products');
                $table->integer('quantity');
                $table->decimal('price', 10, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_cart_items')) {
            Schema::create('oms_cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('oms_products');
                $table->integer('quantity');
                $table->timestamps();
                $table->unique(['user_id', 'product_id']);
            });
        }

        if (! Schema::hasTable('oms_payments')) {
            Schema::create('oms_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('oms_orders')->cascadeOnDelete();
                $table->decimal('amount', 10, 2);
                $table->enum('payment_method', ['cod', 'card', 'upi'])->default('cod');
                $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
                $table->string('transaction_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_shipments')) {
            Schema::create('oms_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('oms_orders')->cascadeOnDelete();
                $table->foreignId('shipping_manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('delivery_agent_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('assigned');
                $table->string('tracking_number')->unique();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('out_for_delivery_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_delivery_logs')) {
            Schema::create('oms_delivery_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('oms_shipments')->cascadeOnDelete();
                $table->string('status');
                $table->foreignId('updated_by')->constrained('users');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oms_returns')) {
            Schema::create('oms_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('oms_orders')->cascadeOnDelete();
                $table->text('reason');
                $table->enum('status', ['pending', 'approved', 'rejected', 'completed'])->default('pending');
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('oms_returns');
        Schema::dropIfExists('oms_delivery_logs');
        Schema::dropIfExists('oms_shipments');
        Schema::dropIfExists('oms_payments');
        Schema::dropIfExists('oms_cart_items');
        Schema::dropIfExists('oms_order_items');
        Schema::dropIfExists('oms_orders');
        Schema::dropIfExists('oms_inventories');
        Schema::dropIfExists('oms_products');
    }
};
