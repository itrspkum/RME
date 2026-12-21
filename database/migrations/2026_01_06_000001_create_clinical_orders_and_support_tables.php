<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->unique()->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('verified_by_casemix')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('diagnosis_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnosis_id')->constrained('diagnoses')->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('icd10_id')->nullable()->constrained('icd10_codes')->nullOnDelete();
            $table->string('icd10_code', 20)->index();
            $table->string('icd10_name', 255);
            $table->string('diagnosis_type', 20)->default('primary')->index(); // primary, secondary
            $table->text('clinical_notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('procedures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('medical_action_id')->nullable()->constrained('medical_actions')->nullOnDelete();
            $table->foreignId('icd9cm_id')->nullable()->constrained('icd9cm_codes')->nullOnDelete();
            $table->string('icd9cm_code', 20)->nullable()->index();
            $table->string('procedure_name', 200);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('tariff', 12, 2)->default(0);
            $table->decimal('total_tariff', 12, 2)->default(0);
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('performed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->string('prescription_number', 30)->unique();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('prescribed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('prescribed_at');
            $table->string('status', 30)->default('pending')->index(); // pending, verified, dispensed, cancelled
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('dispensed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dispensed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('prescription_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('medication_id')->nullable()->constrained('medications')->nullOnDelete();
            $table->string('medication_name', 150);
            $table->string('kfa_code', 40)->nullable();
            $table->string('dosage', 80)->nullable();
            $table->string('frequency', 80); // 3x1 sesudah makan
            $table->string('route', 40)->default('Oral');
            $table->string('duration', 50)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('dispensed_quantity')->default(0);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('laboratory_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('ordered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ordered_at');
            $table->string('priority', 20)->default('routine'); // routine, cito
            $table->text('clinical_notes')->nullable();
            $table->string('status', 30)->default('ordered')->index(); // ordered, sample_taken, completed, cancelled
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sample_taken_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('laboratory_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_order_id')->constrained('laboratory_orders')->cascadeOnDelete();
            $table->foreignId('laboratory_test_id')->nullable()->constrained('laboratory_tests')->nullOnDelete();
            $table->string('test_code', 40);
            $table->string('loinc_code', 30)->nullable();
            $table->string('test_name', 150);
            $table->string('result_value', 150)->nullable();
            $table->string('unit', 40)->nullable();
            $table->string('normal_range', 120)->nullable();
            $table->boolean('is_abnormal')->default(false);
            $table->string('interpretation', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('radiology_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('ordered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ordered_at');
            $table->string('priority', 20)->default('routine'); // routine, cito
            $table->text('clinical_indication')->nullable();
            $table->string('status', 30)->default('ordered')->index(); // ordered, in_progress, completed, cancelled
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('radiology_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radiology_order_id')->constrained('radiology_orders')->cascadeOnDelete();
            $table->foreignId('radiology_test_id')->nullable()->constrained('radiology_tests')->nullOnDelete();
            $table->string('test_code', 40);
            $table->string('loinc_code', 30)->nullable();
            $table->string('test_name', 150);
            $table->string('modality', 40)->default('X-Ray');
            $table->text('findings')->nullable();
            $table->text('impression')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('radiologist_name', 120)->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_results');
        Schema::dropIfExists('radiology_orders');
        Schema::dropIfExists('laboratory_results');
        Schema::dropIfExists('laboratory_orders');
        Schema::dropIfExists('prescription_details');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('procedures');
        Schema::dropIfExists('diagnosis_details');
        Schema::dropIfExists('diagnoses');
    }
};
