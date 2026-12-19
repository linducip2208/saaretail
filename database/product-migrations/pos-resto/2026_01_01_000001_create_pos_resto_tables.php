<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema operasional POS RestO (database terisolasi per Company x Product).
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

        Schema::create('resto_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name');
            $table->string('area', 80)->nullable();
            $table->unsignedInteger('capacity')->default(4);
            $table->string('status', 20)->default('available'); // available|reserved|occupied|cleaning
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'code']);
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['outlet_id', 'active']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('menu_category_id')->constrained('menu_categories')->cascadeOnDelete();
            $table->string('sku', 60);
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->string('station', 60)->nullable(); // grill|fry|bar|cold
            $table->boolean('available')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'sku']);
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('resto_table_id')->nullable()->constrained('resto_tables')->nullOnDelete();
            $table->string('customer_name');
            $table->string('phone', 40)->nullable();
            $table->unsignedSmallInteger('party_size')->default(2);
            $table->dateTime('reserved_at');
            $table->string('status', 20)->default('booked'); // booked|seated|cancelled|no_show
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'reserved_at']);
        });

        Schema::create('resto_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('resto_table_id')->nullable()->constrained('resto_tables')->nullOnDelete();
            $table->string('number', 60)->unique();
            $table->string('order_type', 20)->default('dine_in'); // dine_in|takeaway|delivery
            $table->string('status', 20)->default('open'); // open|confirmed|preparing|ready|served|paid|cancelled
            $table->unsignedSmallInteger('guests')->default(1);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('service_charge')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_total')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('resto_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resto_order_id')->constrained('resto_orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->string('name');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('amount')->default(0);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending'); // pending|preparing|ready|served|cancelled
            $table->timestamps();
        });

        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resto_order_id')->constrained('resto_orders')->cascadeOnDelete();
            $table->string('station', 60)->nullable();
            $table->string('status', 20)->default('queued'); // queued|firing|preparing|ready|served|cancelled
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'station']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('resto_order_items');
        Schema::dropIfExists('resto_orders');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
        Schema::dropIfExists('resto_tables');
        Schema::dropIfExists('users');
        Schema::dropIfExists('outlets');
    }
};
