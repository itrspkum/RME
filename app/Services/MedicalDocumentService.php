<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\Encounter;
use App\Models\HospitalSetting;
use App\Models\MedicalDocument;
use App\Models\MedicalSummary;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalDocumentService
{
    public function generateOrLoadSummary(Encounter $encounter, User $actor): MedicalSummary
    {
        return DB::transaction(function () use ($encounter, $actor): MedicalSummary {
            $encounter->load([
                'patient',
                'doctor',
                'polyclinic',
                'registration',
                'medicalRecord.anamnesis',
                'medicalRecord.latestVitalSign',
                'medicalRecord.physicalExamination',
                'inpatientRecord',
                'diagnosisDetails',
                'procedures',
                'prescriptions.details',
                'laboratoryOrders.results',
                'radiologyOrders.results',
                'medicalSummary',
            ]);

            if ($encounter->medicalSummary) {
                return $encounter->medicalSummary;
            }

            $snapshot = $this->buildSnapshotFromEncounter($encounter);
            $summaryNumber = $this->generateDailySequence(
                MedicalSummary::class,
                'summary_number',
                'RES-' . Carbon::today()->format('Ymd') . '-'
            );

            /** @var MedicalSummary $summary */
            $summary = MedicalSummary::query()->create([
                'summary_number' => $summaryNumber,
                'encounter_id' => $encounter->id,
                'medical_record_id' => $encounter->medicalRecord?->id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $encounter->doctor_id,
                'created_by' => $actor->id,
                ...$snapshot,
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'medical_documents',
                "Membuat Resume Medis {$summary->summary_number} untuk {$encounter->patient?->name}",
                $summary
            );

            return $summary->fresh(['patient', 'doctor', 'encounter.polyclinic']);
        });
    }

    public function updateSummary(MedicalSummary $summary, array $data, User $actor): MedicalSummary
    {
        if ($summary->is_finalized) {
            throw ValidationException::withMessages([
                'summary' => 'Resume medis sudah difinalisasi dan ditandatangani sehingga tidak dapat diubah.',
            ]);
        }

        $summary->update($data);

        AuditService::log(
            AuditAction::UPDATE,
            'medical_documents',
            "Memperbarui Resume Medis {$summary->summary_number} oleh {$actor->name}",
            $summary
        );

        return $summary->fresh();
    }

    public function verifyCasemix(MedicalSummary $summary, array $data, User $verifier): MedicalSummary
    {
        return DB::transaction(function () use ($summary, $data, $verifier): MedicalSummary {
            $summary->update([
                'casemix_verified' => true,
                'ina_cbg_code' => $data['ina_cbg_code'] ?? $summary->ina_cbg_code,
                'casemix_notes' => $data['casemix_notes'] ?? $summary->casemix_notes,
                'casemix_verified_by' => $verifier->id,
                'casemix_verified_at' => now(),
            ]);

            $summary->encounter?->diagnosis?->update([
                'verified_by_casemix' => $verifier->id,
                'verified_at' => now(),
            ]);

            AuditService::log(
                AuditAction::UPDATE,
                'casemix',
                "Verifikasi Casemix Resume Medis {$summary->summary_number} (INA-CBG: " . ($summary->ina_cbg_code ?: '-') . ')',
                $summary
            );

            return $summary->fresh(['casemixVerifiedBy']);
        });
    }

    public function finalizeSummary(MedicalSummary $summary, User $signer): MedicalSummary
    {
        if ($summary->is_finalized) {
            throw ValidationException::withMessages([
                'summary' => 'Resume medis ini sudah difinalisasi.',
            ]);
        }

        $finalizedAt = now();
        $payload = json_encode([
            'summary_number' => $summary->summary_number,
            'encounter_id' => $summary->encounter_id,
            'final_diagnoses_text' => $summary->final_diagnoses_text,
            'procedures_text' => $summary->procedures_text,
            'signer_id' => $signer->id,
            'finalized_at' => $finalizedAt->toIso8601String(),
        ]);

        $hash = hash_hmac('sha256', (string) $payload, (string) config('app.key'));

        $summary->update([
            'is_finalized' => true,
            'finalized_by' => $signer->id,
            'finalized_at' => $finalizedAt,
            'signature_hash' => $hash,
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'medical_documents',
            "Finalisasi & TTE Resume Medis {$summary->summary_number} oleh {$signer->name}",
            $summary
        );

        return $summary->fresh(['finalizedBy']);
    }

    public function createDocument(Encounter $encounter, array $data, User $issuer): MedicalDocument
    {
        return DB::transaction(function () use ($encounter, $data, $issuer): MedicalDocument {
            $docNumber = $this->generateDailySequence(
                MedicalDocument::class,
                'document_number',
                'DOC-' . Carbon::today()->format('Ymd') . '-'
            );

            /** @var MedicalDocument $doc */
            $doc = MedicalDocument::query()->create([
                'document_number' => $docNumber,
                'encounter_id' => $encounter->id,
                'patient_id' => $encounter->patient_id,
                'document_type' => $data['document_type'],
                'title' => $data['title'],
                'payload' => $data['payload'] ?? [],
                'notes' => $data['notes'] ?? null,
                'issued_by' => $issuer->id,
                'issued_at' => now(),
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'medical_documents',
                "Menerbitkan dokumen {$doc->document_number} ({$doc->title}) untuk {$encounter->patient?->name}",
                $doc
            );

            return $doc;
        });
    }

    /**
     * Render a DomPDF response with hospital header metadata.
     *
     * @param  array<string, mixed>  $data
     */
    public function renderPdfResponse(string $view, array $data, string $filename): Response
    {
        $hospital = [
            'name' => HospitalSetting::getValue('hospital_name', 'RS PKU Muhammadiyah Pamotan'),
            'code' => HospitalSetting::getValue('hospital_code', '3171001'),
            'address' => HospitalSetting::getValue('hospital_address', 'Jl. Kesehatan Raya No. 100, Jakarta'),
            'phone' => HospitalSetting::getValue('hospital_phone', '(021) 555-0199'),
        ];

        $pdf = Pdf::loadView($view, array_merge($data, ['hospital' => $hospital]))
            ->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshotFromEncounter(Encounter $encounter): array
    {
        $rec = $encounter->medicalRecord;
        $anam = $rec?->anamnesis;
        $vs = $rec?->latestVitalSign;
        $ranap = $encounter->inpatientRecord;

        $admissionReason = $anam?->chief_complaint
            ?? $encounter->registration?->chief_complaint_initial
            ?? 'Evaluasi dan tata laksana medis';

        $clinicalSummary = $ranap?->discharge_summary
            ?? collect([
                $anam?->history_of_present_illness,
                $rec?->soap_subjective ? "S: {$rec->soap_subjective}" : null,
                $rec?->soap_assessment ? "A: {$rec->soap_assessment}" : null,
                $rec?->soap_planning ? "P: {$rec->soap_planning}" : null,
            ])->filter()->implode("\n");

        $physicalSummary = $vs
            ? "TD: {$vs->blood_pressure_text}, Nadi: " . ($vs->heart_rate ?? '-') . ' x/mnt, RR: ' . ($vs->respiratory_rate ?? '-') . ' x/mnt, Suhu: ' . ($vs->temperature ?? '-') . ' C, SpO2: ' . ($vs->spo2 ?? '-') . '%, Kesadaran: ' . ($vs->consciousness ?? 'Compos Mentis')
            : ($rec?->soap_objective ?? '-');

        $labLines = $encounter->laboratoryOrders->flatMap(fn ($o) => $o->results->map(
            fn ($r) => "{$r->test_name}: " . ($r->result_value !== null ? "{$r->result_value} {$r->unit}" : 'Menunggu')
        ));
        $radLines = $encounter->radiologyOrders->flatMap(fn ($o) => $o->results->map(
            fn ($r) => "[{$r->modality}] {$r->test_name}: " . ($r->impression ?: 'Menunggu expertise')
        ));

        $supporting = $labLines->merge($radLines)->implode("\n");

        $diagnosesText = $encounter->diagnosisDetails->map(
            fn ($d) => strtoupper($d->diagnosis_type) . ": [{$d->icd10_code}] {$d->icd10_name}"
        )->implode("\n");

        $proceduresText = $encounter->procedures->map(
            fn ($p) => ($p->icd9cm_code ? "[{$p->icd9cm_code}] " : '') . "{$p->procedure_name} (x{$p->quantity})"
        )->implode("\n");

        $medsText = $encounter->prescriptions->flatMap(fn ($rx) => $rx->details->map(
            fn ($d) => "{$d->medication_name} — {$d->frequency} ({$d->route}), Qty: {$d->quantity}"
        ))->implode("\n") ?: ($rec?->therapy_plan ?? '');

        return [
            'admission_reason' => $admissionReason,
            'clinical_summary' => $clinicalSummary ?: null,
            'physical_summary' => $physicalSummary ?: null,
            'supporting_exam_summary' => $supporting ?: null,
            'final_diagnoses_text' => $diagnosesText ?: $ranap?->discharge_diagnosis,
            'procedures_text' => $proceduresText ?: null,
            'medications_text' => $medsText ?: null,
            'discharge_condition' => $ranap?->discharge_condition ?? 'Membaik',
            'follow_up_instruction' => $ranap?->discharge_instructions ?? $rec?->follow_up_instruction ?? $rec?->patient_education,
            'follow_up_date' => $ranap?->follow_up_date ?? $rec?->follow_up_date,
        ];
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function generateDailySequence(string $modelClass, string $column, string $prefix): string
    {
        $latest = $modelClass::withTrashed()
            ->where($column, 'like', $prefix . '%')
            ->lockForUpdate()
            ->max($column);

        $next = 1;
        if ($latest && str_starts_with((string) $latest, $prefix)) {
            $next = ((int) substr((string) $latest, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
