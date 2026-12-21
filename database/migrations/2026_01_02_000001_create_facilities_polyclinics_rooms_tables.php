<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('healthcare_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('facility_type', 60)->default('Rumah Sakit');
            $table->string('hospital_class', 20)->nullable();
            $table->string('satusehat_organization_id', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('website', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('polyclinics', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('department', 80)->nullable();
            $table->string('floor', 30)->nullable();
            $table->string('phone_ext', 20)->nullable();
            $table->integer('daily_quota')->default(50);
            $table->string('satusehat_location_id', 100)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->string('room_code', 30)->unique();
            $table->string('name', 120);
            $table->string('room_type', 40)->default('rawat_inap')->index(); // rawat_inap, poli, igd, icu, operasi, penunjang
            $table->string('ward_name', 80)->nullable();
            $table->string('class_name', 40)->nullable(); // VVIP, VIP, Kelas 1, Kelas 2, Kelas 3
            $table->string('floor', 30)->nullable();
            $table->unsignedInteger('bed_capacity')->default(1);
            $table->unsignedInteger('occupied_beds')->default(0);
            $table->decimal('daily_tariff', 12, 2)->default(0);
            $table->string('satusehat_location_id', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('polyclinics');
        Schema::dropIfExists('healthcare_facilities');
    }
};
