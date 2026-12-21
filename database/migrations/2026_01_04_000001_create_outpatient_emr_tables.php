<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_number', 30)->unique();
            $table->foreignId('encounter_id')->unique()->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->foreignId('nurse_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('record_type', 30)->default('rawat_jalan')->index();
            $table->text('soap_subjective')->nullable();
            $table->text('soap_objective')->nullable();
            $table->text('soap_assessment')->nullable();
            $table->text('soap_planning')->nullable();
            $table->text('therapy_plan')->nullable();
            $table->text('patient_education')->nullable();
            $table->text('follow_up_instruction')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('status', 30)->default('draft')->index(); // draft, completed, signed
            $table->boolean('is_signed')->default(false)->index();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->string('signature_hash', 128)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('anamneses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->unique()->constrained('medical_records')->cascadeOnDelete();
            $table->text('chief_complaint');
            $table->text('history_of_present_illness')->nullable();
            $table->text('past_medical_history')->nullable();
            $table->text('family_history')->nullable();
            $table->text('allergy_history')->nullable();
            $table->text('medication_history')->nullable();
            $table->text('psychosocial_history')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained('medical_records')->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->unsignedSmallInteger('systolic_bp')->nullable();
            $table->unsignedSmallInteger('diastolic_bp')->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 2)->nullable();
            $table->decimal('bmi', 5, 2)->nullable();
            $table->unsignedTinyInteger('pain_scale')->nullable();
            $table->string('consciousness', 50)->default('Compos Mentis');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('measured_at')->nullable();
            $table->timestamps();
        });

        Schema::create('physical_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->unique()->constrained('medical_records')->cascadeOnDelete();
            $table->string('general_appearance', 100)->default('Tampak Sakit Ringan');
            $table->unsignedTinyInteger('gcs_eye')->default(4);
            $table->unsignedTinyInteger('gcs_verbal')->default(5);
            $table->unsignedTinyInteger('gcs_motor')->default(6);
            $table->text('head_neck')->nullable();
            $table->text('thorax_cardio_pulmo')->nullable();
            $table->text('abdomen')->nullable();
            $table->text('extremities')->nullable();
            $table->text('neurological')->nullable();
            $table->text('skin_integument')->nullable();
            $table->text('other_findings')->nullable();
            $table->foreignId('examined_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_examinations');
        Schema::dropIfExists('vital_signs');
        Schema::dropIfExists('anamneses');
        Schema::dropIfExists('medical_records');
    }
};
