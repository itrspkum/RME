<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 30)->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('registration_date')->index();
            $table->string('service_type', 30)->default('rawat_jalan')->index(); // rawat_jalan, igd, rawat_inap
            $table->string('visit_type', 20)->default('lama'); // baru, lama
            $table->string('payment_type', 40)->default('Umum'); // Umum, BPJS, Asuransi Lain
            $table->text('insurance_number')->nullable(); // encrypted
            $table->string('sep_number', 50)->nullable();
            $table->string('referral_source', 120)->nullable();
            $table->text('chief_complaint_initial')->nullable();
            $table->unsignedInteger('queue_number')->nullable();
            $table->string('queue_code', 30)->nullable()->index();
            $table->string('status', 30)->default('arrived')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->string('encounter_number', 30)->unique();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('encounter_type', 30)->default('rawat_jalan')->index(); // rawat_jalan, igd, rawat_inap
            $table->string('status', 30)->default('arrived')->index();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('discharged_at')->nullable();
            $table->string('satusehat_encounter_id', 100)->nullable()->index();
            $table->string('satusehat_status', 30)->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounters');
        Schema::dropIfExists('registrations');
    }
};
