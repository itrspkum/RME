<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\Doctor;
use App\Models\HealthcareFacility;
use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use App\Models\LaboratoryTest;
use App\Models\MedicalAction;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Practitioner;
use App\Models\RadiologyTest;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class MasterDataService
{
    public function __construct(private readonly MedicalRecordNumberService $rmService)
    {
    }

    /**
     * @return array<string, int>
     */
    public function getSummaryCounts(): array
    {
        return [
            'patients' => Patient::query()->count(),
            'doctors' => Doctor::query()->count(),
            'practitioners' => Practitioner::query()->count(),
            'polyclinics' => Polyclinic::query()->count(),
            'rooms' => Room::query()->count(),
            'facilities' => HealthcareFacility::query()->count(),
            'medications' => Medication::query()->count(),
            'low_stock_medications' => Medication::query()->whereColumn('stock', '<=', 'min_stock')->count(),
            'medical_actions' => MedicalAction::query()->count(),
            'icd10_codes' => Icd10Code::query()->count(),
            'icd9cm_codes' => Icd9cmCode::query()->count(),
            'laboratory_tests' => LaboratoryTest::query()->count(),
            'radiology_tests' => RadiologyTest::query()->count(),
        ];
    }

    public function createPatient(array $data): Patient
    {
        return DB::transaction(function () use ($data): Patient {
            $rmNumber = ! empty($data['medical_record_number'])
                ? str_pad(preg_replace('/\D/', '', (string) $data['medical_record_number']), 6, '0', STR_PAD_LEFT)
                : $this->rmService->generateNext();

            $patient = Patient::query()->create([
                ...$data,
                'medical_record_number' => $rmNumber,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'master_patients',
                "Menambah data pasien baru: {$patient->name} (No. RM: {$patient->medical_record_number})",
                $patient,
                null,
                [
                    'medical_record_number' => $patient->medical_record_number,
                    'name' => $patient->name,
                    'gender' => $patient->gender,
                    'insurance_type' => $patient->insurance_type,
                ]
            );

            return $patient;
        });
    }

    public function updatePatient(Patient $patient, array $data): Patient
    {
        return DB::transaction(function () use ($patient, $data): Patient {
            $oldSnapshot = [
                'name' => $patient->name,
                'phone' => $patient->phone,
                'insurance_type' => $patient->insurance_type,
                'is_active' => $patient->is_active,
            ];

            unset($data['medical_record_number']);

            $patient->update([
                ...$data,
                'is_active' => (bool) ($data['is_active'] ?? $patient->is_active),
            ]);

            AuditService::log(
                AuditAction::UPDATE,
                'master_patients',
                "Memperbarui data pasien: {$patient->name} (No. RM: {$patient->medical_record_number})",
                $patient,
                $oldSnapshot,
                [
                    'name' => $patient->name,
                    'phone' => $patient->phone,
                    'insurance_type' => $patient->insurance_type,
                    'is_active' => $patient->is_active,
                ]
            );

            return $patient;
        });
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function createRecord(string $modelClass, array $data, string $module, string $description): Model
    {
        return DB::transaction(function () use ($modelClass, $data, $module, $description): Model {
            /** @var Model $record */
            $record = $modelClass::query()->create($data);

            AuditService::log(
                AuditAction::CREATE,
                $module,
                $description,
                $record,
                null,
                $this->sanitizeAuditAttributes($record->toArray())
            );

            return $record;
        });
    }

    public function updateRecord(Model $record, array $data, string $module, string $description): Model
    {
        return DB::transaction(function () use ($record, $data, $module, $description): Model {
            $oldSnapshot = $this->sanitizeAuditAttributes($record->toArray());
            $record->update($data);

            AuditService::log(
                AuditAction::UPDATE,
                $module,
                $description,
                $record,
                $oldSnapshot,
                $this->sanitizeAuditAttributes($record->fresh()->toArray())
            );

            return $record;
        });
    }

    public function deleteRecord(Model $record, string $module, string $description): void
    {
        DB::transaction(function () use ($record, $module, $description): void {
            $oldSnapshot = $this->sanitizeAuditAttributes($record->toArray());
            $record->delete();

            AuditService::log(
                AuditAction::DELETE,
                $module,
                $description,
                $record,
                $oldSnapshot,
                null
            );
        });
    }

    public function importIcdCsv(string $type, UploadedFile $file): int
    {
        $modelClass = $type === 'icd9cm' ? Icd9cmCode::class : Icd10Code::class;
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return 0;
        }

        $imported = 0;
        $headerChecked = false;

        DB::transaction(function () use ($handle, $modelClass, &$imported, &$headerChecked): void {
            while (($row = fgetcsv($handle, 2000, ',')) !== false) {
                if (count($row) < 2) {
                    continue;
                }

                $code = trim((string) ($row[0] ?? ''));
                $nameEn = trim((string) ($row[1] ?? ''));
                $nameId = trim((string) ($row[2] ?? ''));
                $chapter = trim((string) ($row[3] ?? ''));

                if (! $headerChecked) {
                    $headerChecked = true;
                    if (strtolower($code) === 'code' || strtolower($code) === 'kode') {
                        continue;
                    }
                }

                if ($code === '' || $nameEn === '') {
                    continue;
                }

                $modelClass::query()->updateOrCreate(
                    ['code' => strtoupper($code)],
                    [
                        'name_en' => $nameEn,
                        'name_id' => $nameId !== '' ? $nameId : null,
                        'chapter' => $chapter !== '' ? $chapter : null,
                        'is_active' => true,
                    ]
                );

                $imported++;
            }
        });

        fclose($handle);

        AuditService::log(
            AuditAction::CREATE,
            "master_{$type}",
            "Mengimpor {$imported} kode terminologi " . strtoupper($type) . ' dari file CSV.',
            null,
            null,
            ['type' => $type, 'imported_count' => $imported]
        );

        return $imported;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function sanitizeAuditAttributes(array $attributes): array
    {
        foreach (['nik', 'nik_hash', 'insurance_number'] as $sensitiveKey) {
            if (array_key_exists($sensitiveKey, $attributes)) {
                $attributes[$sensitiveKey] = $attributes[$sensitiveKey] ? '[ENCRYPTED]' : null;
            }
        }

        return $attributes;
    }
}
