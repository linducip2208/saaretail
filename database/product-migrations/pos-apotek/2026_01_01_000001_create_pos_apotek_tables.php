<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema operasional POS Apotek (database terisolasi per Company x Product).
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

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('sku', 60);
            $table->string('name');
            $table->string('generic_name', 190)->nullable();
            $table->string('category', 100)->nullable();
            $table->string('unit', 30)->default('tablet');
            $table->unsignedBigInteger('price')->default(0);
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->boolean('is_controlled')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'sku']);
            $table->index(['outlet_id', 'active']);
        });

        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('batch_number', 80);
            $table->date('expired_date');
            $table->decimal('quantity', 12, 3)->default(0);
            $table->unsignedBigInteger('cost_price')->default(0);
            $table->date('received_at')->nullable();
            $table->timestamps();
            $table->unique(['medicine_id', 'batch_number']);
            $table->index(['expired_date', 'quantity']);
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('number', 60)->unique();
            $table->string('patient_name');
            $table->string('patient_phone', 40)->nullable();
            $table->string('doctor_name', 150)->nullable();
            $table->string('status', 20)->default('received'); // received|validated|dispensed|rejected|cancelled
            $table->text('notes')->nullable();
            $table->string('validated_by', 150)->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->string('dispensed_by', 150)->nullable();
            $table->timestamp('dispensed_at')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->string('medicine_name');
            $table->string('dosage', 120)->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamps();
        });

        Schema::create('dispensing_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->string('medicine_name', 190)->nullable();
            $table->string('batch_number', 80)->nullable();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['prescription_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensing_logs');
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('users');
        Schema::dropIfExists('outlets');
    }
};
