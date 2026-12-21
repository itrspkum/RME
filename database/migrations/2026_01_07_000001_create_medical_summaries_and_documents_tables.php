<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_summaries', function (Blueprint $table) {
            $table->id();
            $table->string('summary_number', 30)->unique();
            $table->foreignId('encounter_id')->unique()->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->text('admission_reason')->nullable();
            $table->text('clinical_summary')->nullable();
            $table->text('physical_summary')->nullable();
            $table->text('supporting_exam_summary')->nullable();
            $table->text('final_diagnoses_text')->nullable();
            $table->text('procedures_text')->nullable();
            $table->text('medications_text')->nullable();
            $table->string('discharge_condition', 60)->default('Membaik');
            $table->text('follow_up_instruction')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->boolean('casemix_verified')->default(false)->index();
            $table->string('ina_cbg_code', 40)->nullable();
            $table->text('casemix_notes')->nullable();
            $table->foreignId('casemix_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('casemix_verified_at')->nullable();
            $table->boolean('is_finalized')->default(false)->index();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->string('signature_hash', 128)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('medical_documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 30)->unique();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('document_type', 40)->index(); // resume_medis, surat_rujukan, surat_sakit, surat_sehat
            $table->string('title', 180);
            $table->json('payload')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_documents');
        Schema::dropIfExists('medical_summaries');
    }
};
