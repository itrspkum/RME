<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_depots', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('location', 120)->nullable();
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->string('batch_number', 60)->index();
            $table->string('supplier_name', 150)->nullable();
            $table->date('manufactured_date')->nullable();
            $table->date('expired_date')->index();
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->unsignedInteger('initial_qty')->default(0);
            $table->unsignedInteger('remaining_qty')->default(0);
            $table->timestamp('received_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['medication_id', 'batch_number'], 'med_batch_unique');
        });

        Schema::create('medicine_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_depot_id')->constrained('pharmacy_depots')->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->foreignId('medicine_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->integer('quantity')->default(0);
            $table->integer('min_stock')->default(10);
            $table->timestamp('last_movement_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['pharmacy_depot_id', 'medication_id', 'medicine_batch_id'], 'med_stock_depot_batch_unique');
        });

        Schema::create('pharmacy_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 40)->unique();
            $table->string('transaction_type', 30)->index(); // pembelian, distribusi, pemakaian_pasien, mutasi_masuk, mutasi_keluar, penyesuaian, kadaluarsa
            $table->foreignId('pharmacy_depot_id')->nullable()->constrained('pharmacy_depots')->nullOnDelete();
            $table->foreignId('destination_depot_id')->nullable()->constrained('pharmacy_depots')->nullOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->foreignId('medicine_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->foreignId('prescription_id')->nullable()->constrained('prescriptions')->nullOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('payment_type', 40)->nullable()->index(); // BPJS, Umum, Asuransi Lain, Internal
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->timestamp('transaction_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_transactions');
        Schema::dropIfExists('medicine_stocks');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('pharmacy_depots');
    }
};
