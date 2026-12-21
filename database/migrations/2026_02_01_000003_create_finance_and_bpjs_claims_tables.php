<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospital_budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year')->index();
            $table->unsignedTinyInteger('fiscal_month')->index(); // 1..12
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('category', 60)->index();
            $table->string('budget_type', 30)->default('revenue_target'); // revenue_target, expense_budget
            $table->decimal('target_amount', 16, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 40)->unique();
            $table->date('transaction_date')->index();
            $table->string('entry_type', 20)->index(); // income, expense
            $table->string('category', 50)->index(); // rawat_jalan, rawat_inap, igd, farmasi, laboratorium, radiologi, operasi, pembelian_obat, biaya_sdm, operasional, pemeliharaan_aset, lainnya
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('payment_method_category', 40)->default('Umum')->index(); // BPJS, Umum, Asuransi Lain, Internal
            $table->decimal('amount', 16, 2)->default(0);
            $table->string('description', 255);
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status', 20)->default('posted')->index(); // posted, void
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 40)->unique();
            $table->timestamp('payment_date')->index();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('payer_type', 40)->default('Umum')->index(); // Umum, BPJS, Asuransi Lain
            $table->string('payment_method', 50)->default('Tunai'); // Tunai, QRIS, Transfer, Debit/Kredit, Klaim BPJS, Asuransi
            $table->decimal('amount', 16, 2)->default(0);
            $table->string('reference_number', 80)->nullable();
            $table->string('status', 20)->default('paid')->index(); // paid, partial, void
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bpjs_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 40)->unique();
            $table->string('sep_number', 60)->unique();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->string('service_type', 30)->default('rawat_jalan')->index(); // rawat_jalan, rawat_inap, igd
            $table->string('primary_icd10_code', 20)->nullable()->index();
            $table->string('inacbg_code', 40)->nullable()->index();
            $table->string('inacbg_description', 255)->nullable();
            $table->date('claim_date')->index();
            $table->date('submission_date')->nullable();
            $table->decimal('submitted_amount', 16, 2)->default(0);
            $table->decimal('approved_amount', 16, 2)->default(0);
            $table->decimal('pending_amount', 16, 2)->default(0);
            $table->decimal('paid_amount', 16, 2)->default(0);
            $table->string('status', 30)->default('diajukan')->index(); // draft, diajukan, terkirim, pending, dispute, tidak_layak, dibayar
            $table->text('pending_reason')->nullable();
            $table->unsignedTinyInteger('document_completeness_score')->default(100);
            $table->json('missing_documents')->nullable();
            $table->foreignId('casemix_claim_id')->nullable()->constrained('casemix_claims')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bpjs_claim_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bpjs_claim_id')->constrained('bpjs_claims')->cascadeOnDelete();
            $table->string('item_type', 40)->default('tindakan'); // tindakan, obat, lab, radiologi, kamar, akomodasi
            $table->string('item_code', 40)->nullable();
            $table->string('item_name', 180);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_tariff', 14, 2)->default(0);
            $table->decimal('total_tariff', 15, 2)->default(0);
            $table->boolean('is_verified')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->string('receivable_number', 40)->unique();
            $table->string('receivable_type', 30)->index(); // BPJS, Umum, Asuransi
            $table->string('payer_name', 150);
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('bpjs_claim_id')->nullable()->constrained('bpjs_claims')->nullOnDelete();
            $table->date('invoice_date')->index();
            $table->date('due_date')->nullable()->index();
            $table->decimal('total_amount', 16, 2)->default(0);
            $table->decimal('paid_amount', 16, 2)->default(0);
            $table->decimal('remaining_amount', 16, 2)->default(0);
            $table->string('status', 20)->default('unpaid')->index(); // unpaid, partial, paid, dispute, overdue
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('bpjs_claim_details');
        Schema::dropIfExists('bpjs_claims');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('hospital_budgets');
    }
};
