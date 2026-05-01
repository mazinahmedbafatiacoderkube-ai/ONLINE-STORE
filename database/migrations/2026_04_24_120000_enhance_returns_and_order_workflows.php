<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('oms_orders')) {
            Schema::table('oms_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('oms_orders', 'packed_at')) {
                    $table->timestamp('packed_at')->nullable()->after('payment_status');
                }
            });
        }

        if (Schema::hasTable('oms_returns')) {
            Schema::table('oms_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('oms_returns', 'return_pickup_agent_id')) {
                    $table->foreignId('return_pickup_agent_id')->nullable()->after('assigned_delivery_agent_id')->constrained('users')->nullOnDelete();
                }

                if (! Schema::hasColumn('oms_returns', 'refund_processed_by')) {
                    $table->foreignId('refund_processed_by')->nullable()->after('return_pickup_agent_id')->constrained('users')->nullOnDelete();
                }

                if (! Schema::hasColumn('oms_returns', 'refund_status')) {
                    $table->string('refund_status')->default('pending')->after('refund_processed_by');
                }

                if (! Schema::hasColumn('oms_returns', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('refund_status');
                }
            });
        }

        if (! Schema::hasTable('chats')) {
            Schema::create('chats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('return_request_id')->unique()->constrained('oms_returns')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chat_id')->constrained('chats')->cascadeOnDelete();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->text('message');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chat_messages')) {
            Schema::dropIfExists('chat_messages');
        }

        if (Schema::hasTable('chats')) {
            Schema::dropIfExists('chats');
        }

        if (Schema::hasTable('oms_returns')) {
            Schema::table('oms_returns', function (Blueprint $table) {
                if (Schema::hasColumn('oms_returns', 'is_active')) {
                    $table->dropColumn('is_active');
                }

                if (Schema::hasColumn('oms_returns', 'refund_status')) {
                    $table->dropColumn('refund_status');
                }

                if (Schema::hasColumn('oms_returns', 'refund_processed_by')) {
                    $table->dropConstrainedForeignId('refund_processed_by');
                }

                if (Schema::hasColumn('oms_returns', 'return_pickup_agent_id')) {
                    $table->dropConstrainedForeignId('return_pickup_agent_id');
                }
            });
        }

        if (Schema::hasTable('oms_orders')) {
            Schema::table('oms_orders', function (Blueprint $table) {
                if (Schema::hasColumn('oms_orders', 'packed_at')) {
                    $table->dropColumn('packed_at');
                }
            });
        }
    }
};
