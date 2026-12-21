<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('specialization', 100)->default('Dokter Umum');
            $table->text('nik')->nullable(); // encrypted
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('nip', 50)->nullable();
            $table->string('sip', 80)->nullable();
            $table->string('str_number', 80)->nullable();
            $table->string('ihs_number', 60)->nullable()->index(); // SATUSEHAT Practitioner IHS
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->decimal('consultation_fee', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practitioners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('profession', 60)->index(); // Perawat, Bidan, Apoteker, Analis Lab, Radiografer, Perekam Medis
            $table->text('nik')->nullable(); // encrypted
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('nip', 50)->nullable();
            $table->string('sip', 80)->nullable();
            $table->string('str_number', 80)->nullable();
            $table->string('ihs_number', 60)->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('unit_name', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_number', 6)->unique(); // Format 6 digit: 000001
            $table->text('nik')->nullable(); // encrypted
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('ihs_number', 60)->nullable()->index(); // SATUSEHAT Patient IHS
            $table->string('name', 150)->index();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date');
            $table->enum('gender', ['L', 'P'])->index();
            $table->string('blood_type', 5)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('religion', 30)->nullable();
            $table->string('education', 50)->nullable();
            $table->string('occupation', 80)->nullable();
            $table->string('phone', 30)->nullable()->index();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('village_name', 100)->nullable();
            $table->string('district_name', 100)->nullable();
            $table->string('regency_name', 100)->nullable();
            $table->string('province_name', 100)->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->string('insurance_type', 40)->default('Umum'); // Umum, BPJS, Asuransi Lain
            $table->text('insurance_number')->nullable(); // encrypted
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('emergency_contact_relation', 50)->nullable();
            $table->text('allergy_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
        Schema::dropIfExists('practitioners');
        Schema::dropIfExists('doctors');
    }
};
