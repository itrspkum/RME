<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('category', 50)->default('pelayanan')->index(); // pelayanan, penunjang, manajemen, administrasi
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->string('head_name', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('bed_code', 40)->unique();
            $table->string('bed_number', 20);
            $table->string('class_name', 40)->nullable();
            $table->string('status', 30)->default('available')->index(); // available, occupied, maintenance, reserved
            $table->foreignId('current_inpatient_record_id')->nullable()->constrained('inpatient_records')->nullOnDelete();
            $table->foreignId('current_patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inpatient_record_id')->constrained('inpatient_records')->cascadeOnDelete();
            $table->foreignId('encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('from_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('from_bed_id')->nullable()->constrained('beds')->nullOnDelete();
            $table->foreignId('to_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('to_bed_id')->nullable()->constrained('beds')->nullOnDelete();
            $table->timestamp('transferred_at');
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->boolean('is_referred')->default(false)->after('referral_source');
            $table->boolean('is_control')->default(false)->after('is_referred');
            $table->string('district_name', 100)->nullable()->after('is_control');
        });

        Schema::table('encounters', function (Blueprint $table) {
            $table->string('visit_outcome', 40)->nullable()->after('status')->index(); // pulang, dirawat, rujuk_keluar, meninggal, batal
            $table->string('cancel_reason', 255)->nullable()->after('visit_outcome');
        });

        Schema::table('inpatient_records', function (Blueprint $table) {
            $table->foreignId('bed_id')->nullable()->after('room_id')->constrained('beds')->nullOnDelete();
            $table->date('expected_discharge_date')->nullable()->after('diet_plan');
            $table->string('discharge_readiness', 30)->default('perawatan')->after('expected_discharge_date'); // perawatan, potensi_pulang, siap_pulang
        });

        Schema::table('laboratory_orders', function (Blueprint $table) {
            $table->decimal('total_tariff', 12, 2)->default(0)->after('priority');
            $table->string('result_delivery_status', 30)->default('pending')->after('status'); // pending, validated, sent
        });

        Schema::table('laboratory_results', function (Blueprint $table) {
            $table->boolean('is_critical')->default(false)->after('is_abnormal')->index();
            $table->foreignId('validated_by')->nullable()->after('verified_by')->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable()->after('verified_at');
        });

        Schema::table('radiology_orders', function (Blueprint $table) {
            $table->decimal('total_tariff', 12, 2)->default(0)->after('priority');
            $table->string('ris_pacs_status', 30)->default('pending')->after('status'); // pending, synced, failed
            $table->string('delivery_status', 30)->default('pending')->after('ris_pacs_status'); // pending, sent, read
        });

        Schema::table('radiology_results', function (Blueprint $table) {
            $table->boolean('is_critical')->default(false)->after('impression')->index();
            $table->boolean('is_read')->default(false)->after('is_critical')->index();
            $table->timestamp('read_at')->nullable()->after('reported_at');
        });
    }

    public function down(): void
    {
        Schema::table('radiology_results', function (Blueprint $table) {
            $table->dropColumn(['is_critical', 'is_read', 'read_at']);
        });
        Schema::table('radiology_orders', function (Blueprint $table) {
            $table->dropColumn(['total_tariff', 'ris_pacs_status', 'delivery_status']);
        });
        Schema::table('laboratory_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn(['is_critical', 'validated_at']);
        });
        Schema::table('laboratory_orders', function (Blueprint $table) {
            $table->dropColumn(['total_tariff', 'result_delivery_status']);
        });
        Schema::table('inpatient_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bed_id');
            $table->dropColumn(['expected_discharge_date', 'discharge_readiness']);
        });
        Schema::table('encounters', function (Blueprint $table) {
            $table->dropColumn(['visit_outcome', 'cancel_reason']);
        });
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['is_referred', 'is_control', 'district_name']);
        });

        Schema::dropIfExists('room_transfers');
        Schema::dropIfExists('beds');
        Schema::dropIfExists('departments');
    }
};
