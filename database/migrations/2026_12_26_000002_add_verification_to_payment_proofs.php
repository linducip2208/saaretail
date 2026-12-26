<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_proofs')) {
            return;
        }
        Schema::table('payment_proofs', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_proofs', 'payment_method_id')) {
                $table->unsignedBigInteger('payment_method_id')->nullable()->after('order_id');
            }
            if (! Schema::hasColumn('payment_proofs', 'payment_id')) {
                $table->unsignedBigInteger('payment_id')->nullable()->after('payment_method_id');
            }
            if (! Schema::hasColumn('payment_proofs', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('payment_proofs', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('payment_proofs', 'review_notes')) {
                $table->text('review_notes')->nullable()->after('verified_by');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payment_proofs')) {
            return;
        }
        Schema::table('payment_proofs', function (Blueprint $table) {
            foreach (['review_notes', 'verified_by', 'verified_at', 'payment_id', 'payment_method_id'] as $col) {
                if (Schema::hasColumn('payment_proofs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
