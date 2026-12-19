<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema operasional POS Laundry (database terisolasi per Company x Product).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->unique();
            $table->string('phone', 40)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 30)->default('owner');
            $table->boolean('active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 40);
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'phone']);
        });

        Schema::create('laundry_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('name');
            $table->string('type', 20)->default('weight'); // weight|unit|package
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedSmallInteger('estimated_hours')->default(24);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'code']);
        });

        Schema::create('laundry_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('number', 60)->unique();
            $table->string('status', 20)->default('received'); // received|washing|drying|ironing|packing|qc|rewash|ready|delivered|picked_up|paid|cancelled
            $table->boolean('is_express')->default(false);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('express_fee')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('deposit')->default(0);
            $table->unsignedBigInteger('remaining')->default(0);
            $table->boolean('pickup_delivery')->default(false);
            $table->string('pickup_address', 500)->nullable();
            $table->timestamp('promised_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('laundry_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laundry_order_id')->constrained('laundry_orders')->cascadeOnDelete();
            $table->foreignId('laundry_service_id')->nullable()->constrained('laundry_services')->nullOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('weight');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('amount')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('laundry_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laundry_order_id')->constrained('laundry_orders')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('actor_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['laundry_order_id', 'created_at']);
        });

        Schema::create('laundry_pickups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laundry_order_id')->constrained('laundry_orders')->cascadeOnDelete();
            $table->string('type', 20)->default('delivery'); // pickup|delivery
            $table->string('courier_name', 120)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status', 20)->default('scheduled'); // scheduled|in_transit|delivered|failed
            $table->timestamp('delivered_at')->nullable();
            $table->string('address', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laundry_pickups');
        Schema::dropIfExists('laundry_status_histories');
        Schema::dropIfExists('laundry_order_items');
        Schema::dropIfExists('laundry_orders');
        Schema::dropIfExists('laundry_services');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('users');
        Schema::dropIfExists('outlets');
    }
};
