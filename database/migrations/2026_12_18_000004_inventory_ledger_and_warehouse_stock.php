<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant DB v2.34.0: inventory ledger & saldo per cabang/gudang + workflow transfer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('batch_number', 100)->nullable();
            $table->date('expired_date')->nullable();
            $table->decimal('quantity', 15, 2)->default(0);
            $table->timestamps();
            $table->index(['outlet_id', 'warehouse_id', 'product_id'], 'stock_balances_scope_idx');
            $table->index(['product_id', 'outlet_id'], 'stock_balances_product_idx');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('outlet_id')->constrained('warehouses')->nullOnDelete();
            $table->string('unit', 40)->nullable()->after('quantity');
            $table->string('reason', 255)->nullable()->after('notes');
            $table->unsignedBigInteger('created_by')->nullable()->after('reason');
            $table->string('movement_type', 60)->nullable()->after('type');
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->foreignId('from_warehouse_id')->nullable()->after('to_outlet_id')->constrained('warehouses')->nullOnDelete();
            $table->foreignId('to_warehouse_id')->nullable()->after('from_warehouse_id')->constrained('warehouses')->nullOnDelete();
            $table->unsignedBigInteger('requested_by')->nullable()->after('user_id');
            $table->unsignedBigInteger('approved_by')->nullable()->after('requested_by');
            $table->unsignedBigInteger('received_by')->nullable()->after('approved_by');
            $table->timestamp('requested_at')->nullable()->after('status');
            $table->timestamp('approved_at')->nullable()->after('requested_at');
            $table->timestamp('in_transit_at')->nullable()->after('approved_at');
            $table->timestamp('received_at')->nullable()->after('in_transit_at');
            $table->timestamp('completed_at')->nullable()->after('received_at');
            $table->text('discrepancy_notes')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropForeign(['from_warehouse_id']);
            $table->dropForeign(['to_warehouse_id']);
        });
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropColumn([
                'from_warehouse_id', 'to_warehouse_id', 'requested_by', 'approved_by', 'received_by',
                'requested_at', 'approved_at', 'in_transit_at', 'received_at', 'completed_at', 'discrepancy_notes',
            ]);
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['warehouse_id', 'unit', 'reason', 'created_by', 'movement_type']);
        });
        Schema::dropIfExists('stock_balances');
    }
};
