<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satusehat_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('environment', 20)->default('sandbox')->unique();
            $table->string('organization_id', 100)->nullable();
            $table->text('client_id')->nullable(); // encrypted
            $table->text('client_secret')->nullable(); // encrypted
            $table->string('auth_url', 255);
            $table->string('fhir_base_url', 255);
            $table->text('access_token')->nullable(); // encrypted
            $table->timestamp('token_expires_at')->nullable();
            $table->boolean('simulation_mode')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('satusehat_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 60)->index(); // facility, polyclinic, room, medication, lab_test, rad_test
            $table->unsignedBigInteger('entity_id')->index();
            $table->string('local_code', 60)->nullable();
            $table->string('satusehat_code', 120);
            $table->string('coding_system', 180)->nullable();
            $table->string('display_name', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id']);
        });

        Schema::create('satusehat_resource_references', function (Blueprint $table) {
            $table->id();
            $table->string('local_type', 60)->index();
            $table->unsignedBigInteger('local_id')->index();
            $table->string('resource_type', 60)->index();
            $table->string('satusehat_id', 120)->index();
            $table->string('environment', 20)->default('sandbox');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['local_type', 'local_id', 'resource_type', 'environment'], 'ss_res_ref_unique');
        });

        Schema::create('satusehat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->string('resource_type', 60)->index();
            $table->string('local_type', 60)->nullable();
            $table->unsignedBigInteger('local_id')->nullable();
            $table->string('environment', 20)->default('sandbox')->index();
            $table->string('endpoint', 255);
            $table->string('http_method', 10)->default('POST');
            $table->longText('request_payload')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->longText('response_body')->nullable();
            $table->string('satusehat_id', 120)->nullable()->index();
            $table->string('status', 30)->default('pending')->index(); // pending, success, failed
            $table->text('error_message')->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satusehat_logs');
        Schema::dropIfExists('satusehat_resource_references');
        Schema::dropIfExists('satusehat_mappings');
        Schema::dropIfExists('satusehat_configurations');
    }
};
