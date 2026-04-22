<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('oms_products') && ! Schema::hasColumn('oms_products', 'stock')) {
            Schema::table('oms_products', function (Blueprint $table) {
                $table->unsignedInteger('stock')->default(0)->after('price');
            });
        }

        if (Schema::hasTable('oms_shipments')) {
            Schema::table('oms_shipments', function (Blueprint $table) {
                if (! Schema::hasColumn('oms_shipments', 'assigned_at')) {
                    $table->timestamp('assigned_at')->nullable()->after('tracking_number');
                }

                if (! Schema::hasColumn('oms_shipments', 'out_for_delivery_at')) {
                    $table->timestamp('out_for_delivery_at')->nullable()->after('assigned_at');
                }

                if (! Schema::hasColumn('oms_shipments', 'delivered_at')) {
                    $table->timestamp('delivered_at')->nullable()->after('out_for_delivery_at');
                }
            });
        }

        if (Schema::hasTable('oms_orders') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE oms_orders MODIFY status VARCHAR(255) NOT NULL DEFAULT 'pending'");
        }

        if (Schema::hasTable('oms_shipments') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE oms_shipments MODIFY status VARCHAR(255) NOT NULL DEFAULT 'assigned'");
        }

        if (Schema::hasTable('oms_products') && Schema::hasTable('oms_inventories')) {
            DB::table('oms_products')
                ->leftJoin('oms_inventories', 'oms_inventories.product_id', '=', 'oms_products.id')
                ->update([
                    'oms_products.stock' => DB::raw('COALESCE(oms_inventories.available_stock, 0)'),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('oms_shipments')) {
            Schema::table('oms_shipments', function (Blueprint $table) {
                if (Schema::hasColumn('oms_shipments', 'delivered_at')) {
                    $table->dropColumn('delivered_at');
                }

                if (Schema::hasColumn('oms_shipments', 'out_for_delivery_at')) {
                    $table->dropColumn('out_for_delivery_at');
                }

                if (Schema::hasColumn('oms_shipments', 'assigned_at')) {
                    $table->dropColumn('assigned_at');
                }
            });
        }

        if (Schema::hasTable('oms_products') && Schema::hasColumn('oms_products', 'stock')) {
            Schema::table('oms_products', function (Blueprint $table) {
                $table->dropColumn('stock');
            });
        }
    }
};
