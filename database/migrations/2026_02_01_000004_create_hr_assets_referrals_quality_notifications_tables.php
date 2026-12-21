<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('referral_number', 40)->unique();
            $table->string('direction', 20)->default('masuk')->index(); // masuk, keluar
            $table->date('referral_date')->index();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('origin_facility_name', 150)->nullable();
            $table->string('origin_facility_type', 40)->default('FKTP')->index(); // FKTP, Puskesmas, Klinik, RS Lain
            $table->string('destination_facility_name', 150)->nullable();
            $table->string('district_name', 100)->nullable()->index();
            $table->string('icd10_code', 20)->nullable()->index();
            $table->string('diagnosis_name', 200)->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('received')->index(); // received, processed, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->string('name', 150);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('practitioner_id')->nullable()->constrained('practitioners')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('category', 30)->index(); // dokter, perawat, nakes_lain, non_medis
            $table->string('position', 100);
            $table->string('employment_status', 30)->default('aktif')->index(); // aktif, cuti, nonaktif
            $table->date('join_date')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('competency_status', 30)->default('valid'); // valid, expiring, expired
            $table->date('license_expiry_date')->nullable();
            $table->decimal('performance_score', 5, 2)->default(85.00);
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employee_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->date('shift_date')->index();
            $table->string('shift_name', 30); // Pagi, Siang, Malam, Non-Shift
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->string('status', 20)->default('scheduled')->index(); // scheduled, completed, absent, leave
            $table->timestamps();
        });

        Schema::create('employee_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('attendance_date')->index();
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('status', 20)->default('hadir')->index(); // hadir, terlambat, cuti, izin, alpha
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('training_title', 180);
            $table->string('provider', 120)->nullable();
            $table->date('training_date');
            $table->unsignedSmallInteger('hours')->default(8);
            $table->date('certificate_valid_until')->nullable();
            $table->string('status', 20)->default('completed'); // completed, scheduled
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 40)->unique();
            $table->string('name', 160);
            $table->string('category', 60)->index(); // Alat Kesehatan, Medis Non-Alkes, IT & Server, Sarana Prasarana, Kendaraan
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('location', 120)->nullable();
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_cost', 16, 2)->default(0);
            $table->decimal('current_value', 16, 2)->default(0);
            $table->string('condition_status', 30)->default('baik')->index(); // baik, rusak_ringan, rusak_berat, dalam_pemeliharaan
            $table->boolean('is_inventoried')->default(true)->index();
            $table->boolean('is_medical_device')->default(false)->index();
            $table->date('last_calibration_date')->nullable();
            $table->date('next_calibration_date')->nullable()->index();
            $table->date('last_maintenance_date')->nullable();
            $table->date('next_maintenance_date')->nullable()->index();
            $table->string('serial_number', 80)->nullable();
            $table->string('vendor_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('asset_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('maintenance_type', 30); // pemeliharaan, kalibrasi, perbaikan
            $table->date('scheduled_date');
            $table->date('performed_date')->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->string('vendor_name', 120)->nullable();
            $table->string('technician_name', 120)->nullable();
            $table->string('result_status', 20)->default('pending'); // pass, fail, pending
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code', 40)->unique();
            $table->string('name', 150);
            $table->string('category', 60)->index(); // BHP Medis, ATK, Logistik Umum, Reagen Lab, Linen
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('unit', 30)->default('Pcs');
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(10);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->timestamp('last_restocked_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_procurements', function (Blueprint $table) {
            $table->id();
            $table->string('procurement_number', 40)->unique();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('supplier_name', 150);
            $table->date('procurement_date')->index();
            $table->integer('quantity');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->string('status', 20)->default('received'); // ordered, received, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('quality_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('indicator_code', 40);
            $table->string('indicator_name', 180);
            $table->string('category', 60)->index(); // Pelayanan, Mutu Nasional, Keselamatan Pasien, Unit
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->unsignedSmallInteger('period_year')->index();
            $table->unsignedTinyInteger('period_month')->index();
            $table->decimal('target_value', 10, 2);
            $table->decimal('actual_value', 10, 2);
            $table->string('unit_label', 30)->default('%');
            $table->string('comparison_operator', 5)->default('>='); // >= or <=
            $table->string('status_color', 20)->default('green'); // green, yellow, red
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['indicator_code', 'period_year', 'period_month'], 'quality_ind_period_unique');
        });

        Schema::create('bpjs_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service_name', 40)->index(); // vclaim, antrean_online, mobile_jkn, rs_online
            $table->string('endpoint', 255);
            $table->string('http_method', 10)->default('POST');
            $table->string('reference_number', 80)->nullable()->index();
            $table->longText('request_payload')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->longText('response_body')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, success, failed
            $table->text('error_message')->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->timestamp('sent_at')->nullable()->index();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('notification_code', 60)->unique();
            $table->string('category', 40)->index(); // farmasi, casemix, rawat_inap, satusehat, aset, keuangan, rekam_medis, pasien
            $table->string('priority', 20)->default('medium')->index(); // critical, high, medium, low
            $table->string('title', 180);
            $table->text('message');
            $table->string('responsible_unit', 100);
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('action_url', 255)->nullable();
            $table->string('status', 20)->default('unread')->index(); // unread, in_progress, resolved
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('notified_at')->nullable()->useCurrent()->index();
            $table->timestamps();
        });

        Schema::create('simrs_api_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('token_hash', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simrs_api_tokens');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('bpjs_logs');
        Schema::dropIfExists('quality_indicators');
        Schema::dropIfExists('inventory_procurements');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('asset_maintenances');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('employee_trainings');
        Schema::dropIfExists('employee_attendances');
        Schema::dropIfExists('employee_shifts');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('referrals');
    }
};
