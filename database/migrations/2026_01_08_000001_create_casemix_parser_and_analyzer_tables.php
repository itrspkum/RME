<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casemix_parser_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 80)->unique();
            $table->string('format_type', 50)->index();
            $table->string('file_version', 80)->nullable();
            $table->string('encoding', 40)->default('UTF-8');
            $table->string('delimiter', 16)->nullable();
            $table->boolean('has_header')->default(true);
            $table->string('enclosure', 8)->nullable();
            $table->json('header_signature')->nullable();
            $table->json('fixed_width_specs')->nullable();
            $table->json('multi_record_specs')->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('casemix_column_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('casemix_parser_profiles')->cascadeOnDelete();
            $table->string('source_column', 120);
            $table->unsignedInteger('source_index')->nullable();
            $table->string('record_type', 40)->default('CLAIM');
            $table->string('target_field', 80)->index();
            $table->string('transform_rule', 60)->nullable();
            $table->boolean('is_required')->default(false);
            $table->string('default_value', 120)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['profile_id', 'source_column', 'record_type'], 'casemix_col_map_unique');
        });

        Schema::create('casemix_imports', function (Blueprint $table) {
            $table->id();
            $table->string('import_code', 40)->unique();
            $table->string('original_filename', 255);
            $table->string('stored_path', 255);
            $table->string('storage_disk', 40)->default('local');
            $table->string('mime_type', 100)->nullable();
            $table->string('file_extension', 20)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('checksum', 64)->unique();
            $table->string('encoding', 40)->nullable();
            $table->string('delimiter', 16)->nullable();
            $table->string('detected_format', 60)->nullable()->index();
            $table->string('detected_version', 80)->nullable();
            $table->boolean('has_header')->default(true);
            $table->json('header_columns')->nullable();
            $table->json('detection_meta')->nullable();
            $table->foreignId('profile_id')->nullable()->constrained('casemix_parser_profiles')->nullOnDelete();
            $table->string('status', 40)->default('uploaded')->index();
            $table->unsignedInteger('total_lines')->default(0);
            $table->unsignedInteger('total_records')->default(0);
            $table->unsignedInteger('processed_records')->default(0);
            $table->unsignedInteger('identified_claims_count')->default(0);
            $table->unsignedInteger('valid_count')->default(0);
            $table->unsignedInteger('warning_count')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->text('error_message')->nullable();
            $table->json('summary_report')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('casemix_import_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casemix_import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('record_type', 40)->default('CLAIM');
            $table->string('claim_key', 80)->nullable()->index();
            $table->string('validation_status', 20)->default('VALID')->index();
            $table->json('raw_columns')->nullable();
            $table->json('normalized_data')->nullable();
            $table->json('present_fields')->nullable();
            $table->json('validation_messages')->nullable();
            $table->timestamps();

            $table->index(['casemix_import_id', 'validation_status'], 'casemix_imp_rec_status_idx');
            $table->index(['casemix_import_id', 'row_number'], 'casemix_imp_rec_row_idx');
        });

        Schema::create('casemix_claim_raw_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casemix_import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->foreignId('casemix_import_record_id')->constrained('casemix_import_records')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->longText('raw_line');
            $table->json('raw_payload')->nullable();
            $table->string('line_checksum', 64)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('casemix_parsing_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casemix_import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->foreignId('casemix_import_record_id')->nullable()->constrained('casemix_import_records')->cascadeOnDelete();
            $table->unsignedInteger('row_number')->nullable();
            $table->string('severity', 20)->default('ERROR')->index();
            $table->string('error_code', 60)->index();
            $table->string('field_name', 120)->nullable();
            $table->text('source_value')->nullable();
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamps();
        });

        Schema::create('casemix_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casemix_import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->foreignId('casemix_import_record_id')->constrained('casemix_import_records')->cascadeOnDelete();
            $table->string('validation_status', 20)->default('VALID')->index();

            // A. Identitas Klaim
            $table->string('nomor_sep', 60)->nullable()->index();
            $table->string('nomor_kartu', 60)->nullable()->index();
            $table->string('nama_pasien', 180)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 20)->nullable();

            // B. Informasi Pelayanan
            $table->string('jenis_pelayanan', 40)->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->string('kelas_rawat', 30)->nullable();
            $table->string('kode_rs', 40)->nullable();

            // C. Diagnosis
            $table->string('diagnosis_utama', 40)->nullable()->index();
            $table->json('diagnosis_sekunder')->nullable();
            $table->json('kode_icd10')->nullable();
            $table->text('deskripsi_diagnosis')->nullable();

            // D. Prosedur
            $table->json('kode_icd9cm')->nullable();
            $table->text('deskripsi_prosedur')->nullable();

            // E. INA-CBG
            $table->string('kode_inacbg', 40)->nullable()->index();
            $table->string('deskripsi_inacbg', 255)->nullable();
            $table->string('severity_level', 20)->nullable();
            $table->decimal('tarif_inacbg', 15, 2)->nullable();
            $table->decimal('tarif_rs', 15, 2)->nullable();
            $table->decimal('total_tarif', 15, 2)->nullable();

            // F. Status Klaim
            $table->string('status_klaim', 60)->nullable();
            $table->date('tanggal_pengajuan')->nullable();
            $table->date('tanggal_verifikasi')->nullable();
            $table->decimal('nilai_disetujui', 15, 2)->nullable();
            $table->decimal('nilai_pending', 15, 2)->nullable();

            // Audit & source availability
            $table->json('present_fields')->nullable();
            $table->json('raw_values')->nullable();
            $table->json('extra_attributes')->nullable();
            $table->timestamps();
        });

        Schema::create('casemix_claim_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('casemix_import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->foreignId('casemix_claim_id')->unique()->constrained('casemix_claims')->cascadeOnDelete();
            $table->foreignId('casemix_import_record_id')->constrained('casemix_import_records')->cascadeOnDelete();
            $table->string('nomor_sep', 60)->nullable()->index();
            $table->unsignedTinyInteger('pending_risk_score')->default(0);
            $table->string('pending_risk_level', 20)->default('low')->index();
            $table->json('pending_risk_factors')->nullable();
            $table->string('revenue_status', 30)->nullable()->index();
            $table->decimal('selisih_tarif', 15, 2)->nullable();
            $table->json('financial_summary')->nullable();
            $table->json('icd_validation')->nullable();
            $table->json('grouper_validation')->nullable();
            $table->json('ai_recommendations')->nullable();
            $table->json('traceability')->nullable();
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casemix_claim_analyses');
        Schema::dropIfExists('casemix_claims');
        Schema::dropIfExists('casemix_parsing_errors');
        Schema::dropIfExists('casemix_claim_raw_data');
        Schema::dropIfExists('casemix_import_records');
        Schema::dropIfExists('casemix_imports');
        Schema::dropIfExists('casemix_column_mappings');
        Schema::dropIfExists('casemix_parser_profiles');
    }
};
