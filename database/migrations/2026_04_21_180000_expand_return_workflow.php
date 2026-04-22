<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('oms_returns')) {
            return;
        }

        Schema::table('oms_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('oms_returns', 'assigned_delivery_agent_id')) {
                $table->foreignId('assigned_delivery_agent_id')->nullable()->after('handled_by')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('oms_returns', 'pickup_assigned_at')) {
                $table->timestamp('pickup_assigned_at')->nullable()->after('assigned_delivery_agent_id');
            }

            if (! Schema::hasColumn('oms_returns', 'picked_up_at')) {
                $table->timestamp('picked_up_at')->nullable()->after('pickup_assigned_at');
            }

            if (! Schema::hasColumn('oms_returns', 'delivered_to_warehouse_at')) {
                $table->timestamp('delivered_to_warehouse_at')->nullable()->after('picked_up_at');
            }

            if (! Schema::hasColumn('oms_returns', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('delivered_to_warehouse_at');
            }
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE oms_returns MODIFY status VARCHAR(255) NOT NULL DEFAULT 'pending'");
        }

        DB::table('oms_returns')
            ->where('status', 'approved')
            ->update(['status' => 'pickup_assigned']);

        DB::table('oms_returns')
            ->where('status', 'completed')
            ->update(['status' => 'delivered_to_warehouse']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('oms_returns')) {
            return;
        }

        Schema::table('oms_returns', function (Blueprint $table) {
            if (Schema::hasColumn('oms_returns', 'refunded_at')) {
                $table->dropColumn('refunded_at');
            }

            if (Schema::hasColumn('oms_returns', 'delivered_to_warehouse_at')) {
                $table->dropColumn('delivered_to_warehouse_at');
            }

            if (Schema::hasColumn('oms_returns', 'picked_up_at')) {
                $table->dropColumn('picked_up_at');
            }

            if (Schema::hasColumn('oms_returns', 'pickup_assigned_at')) {
                $table->dropColumn('pickup_assigned_at');
            }

            if (Schema::hasColumn('oms_returns', 'assigned_delivery_agent_id')) {
                $table->dropConstrainedForeignId('assigned_delivery_agent_id');
            }
        });
    }
};
