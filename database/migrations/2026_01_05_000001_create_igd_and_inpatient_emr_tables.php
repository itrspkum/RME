<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('igd_triages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->unique()->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('triaged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('triage_level', 30)->index();
            $table->string('arrival_mode', 50)->default('Datang Sendiri');
            $table->boolean('trauma_case')->default(false);
            $table->string('airway_status', 100)->default('Bebas / Paten');
            $table->string('breathing_status', 100)->default('Spontan Adekuat');
            $table->string('circulation_status', 100)->default('Nadi Teraba Kuat');
            $table->text('chief_complaint');
            $table->string('disposition', 40)->nullable()->index();
            $table->text('disposition_notes')->nullable();
            $table->string('referred_to', 150)->nullable();
            $table->timestamp('triaged_at');
            $table->timestamp('disposition_at')->nullable();
            $table->timestamps();
        });

        Schema::create('igd_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->cascadeOnDelete();
            $table->foreignId('observed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('observed_at');
            $table->string('consciousness', 50)->default('Compos Mentis');
            $table->unsignedSmallInteger('systolic_bp')->nullable();
            $table->unsignedSmallInteger('diastolic_bp')->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->text('emergency_action');
            $table->text('response_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inpatient_records', function (Blueprint $table) {
            $table->id();
            $table->string('admission_number', 30)->unique();
            $table->foreignId('encounter_id')->unique()->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('attending_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('admitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('admitted_at');
            $table->text('admission_diagnosis')->nullable();
            $table->text('initial_assessment_notes')->nullable();
            $table->string('fall_risk_level', 30)->default('Rendah');
            $table->string('functional_status', 80)->default('Mandiri');
            $table->string('diet_plan', 150)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('discharged_at')->nullable();
            $table->string('discharge_condition', 60)->nullable();
            $table->text('discharge_diagnosis')->nullable();
            $table->text('discharge_summary')->nullable();
            $table->text('discharge_instructions')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->foreignId('discharged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cppt_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inpatient_record_id')->constrained('inpatient_records')->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('profession', 40)->default('Dokter');
            $table->timestamp('recorded_at');
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('planning')->nullable();
            $table->text('instruction')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inpatient_instructions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inpatient_record_id')->constrained('inpatient_records')->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('instructed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 40)->default('Medikamentosa');
            $table->text('instruction');
            $table->string('frequency', 60)->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamp('instructed_at');
            $table->timestamps();
        });

        Schema::create('medication_administrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inpatient_record_id')->constrained('inpatient_records')->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medication_id')->nullable()->constrained('medications')->nullOnDelete();
            $table->string('medication_name', 150);
            $table->string('dose', 80);
            $table->string('route', 40)->default('Oral');
            $table->timestamp('administered_at');
            $table->string('status', 30)->default('given');
            $table->text('notes')->nullable();
            $table->foreignId('administered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_administrations');
        Schema::dropIfExists('inpatient_instructions');
        Schema::dropIfExists('cppt_records');
        Schema::dropIfExists('inpatient_records');
        Schema::dropIfExists('igd_observations');
        Schema::dropIfExists('igd_triages');
    }
};
