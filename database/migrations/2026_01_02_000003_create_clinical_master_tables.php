<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('kfa_code', 40)->nullable()->index(); // Kode KFA SATUSEHAT
            $table->string('name', 150)->index();
            $table->string('generic_name', 150)->nullable();
            $table->string('dosage_form', 60)->default('Tablet'); // Tablet, Kapsul, Sirup, Injeksi, Salep
            $table->string('strength', 60)->nullable(); // 500 mg, 5 mg/5 ml
            $table->string('unit', 30)->default('Tablet');
            $table->string('category', 80)->nullable();
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(10);
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_formulary')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('medical_actions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('icd9cm_code', 20)->nullable()->index();
            $table->string('name', 150)->index();
            $table->string('category', 80)->default('Tindakan Medis');
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->decimal('tariff', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('icd10_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name_en', 255);
            $table->string('name_id', 255)->nullable();
            $table->string('chapter', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('icd9cm_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name_en', 255);
            $table->string('name_id', 255)->nullable();
            $table->string('chapter', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('laboratory_tests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('loinc_code', 30)->nullable()->index(); // Standar LOINC SATUSEHAT
            $table->string('name', 150)->index();
            $table->string('category', 80)->default('Hematologi');
            $table->string('specimen_type', 60)->default('Darah Vena');
            $table->string('unit', 40)->nullable();
            $table->string('normal_range', 120)->nullable();
            $table->decimal('tariff', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('radiology_tests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('loinc_code', 30)->nullable()->index();
            $table->string('name', 150)->index();
            $table->string('modality', 40)->default('X-Ray'); // X-Ray, USG, CT-Scan, MRI
            $table->decimal('tariff', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_tests');
        Schema::dropIfExists('laboratory_tests');
        Schema::dropIfExists('icd9cm_codes');
        Schema::dropIfExists('icd10_codes');
        Schema::dropIfExists('medical_actions');
        Schema::dropIfExists('medications');
    }
};
