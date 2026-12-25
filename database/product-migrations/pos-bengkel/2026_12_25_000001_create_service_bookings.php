<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POS Bengkel: booking servis online dari pelanggan sebelum menjadi work order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('number', 60)->unique();
            $table->string('customer_name');
            $table->string('phone', 40);
            $table->string('plate_number', 30);
            $table->string('brand', 80)->nullable();
            $table->text('complaint')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('preferred_time', 10)->nullable();
            $table->string('status', 20)->default('pending'); // pending|confirmed|converted|cancelled
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_bookings');
    }
};
