<?php

namespace App\Services\Satusehat;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\DiagnosisDetail;
use App\Models\Encounter;
use App\Models\LaboratoryOrder;
use App\Models\Prescription;
use App\Models\PrescriptionDetail;
use App\Models\Procedure;
use App\Models\RadiologyOrder;
use App\Models\VitalSign;
use Illuminate\Support\Str;

class SatusehatFhirMapper
{
    public function mapEncounter(Encounter $encounter, string $organizationId): array
    {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);
        $doctorIhs = $encounter->doctor?->ihs_number ?: ('N-SIM-' . ($encounter->doctor?->code ?? 'DOK'));
        $locationId = $encounter->polyclinic?->satusehat_location_id ?: ('LOC-SIM-' . ($encounter->polyclinic?->code ?? 'POL'));

        [$classCode, $classDisplay] = match ($encounter->encounter_type) {
            EncounterType::IGD => ['EMER', 'emergency'],
            EncounterType::RAWAT_INAP => ['IMP', 'inpatient encounter'],
            default => ['AMB', 'ambulatory'],
        };

        $fhirStatus = match ($encounter->status) {
            EncounterStatus::ARRIVED => 'arrived',
            EncounterStatus::IN_PROGRESS => 'in-progress',
            EncounterStatus::FINISHED => 'finished',
            EncounterStatus::CANCELLED => 'cancelled',
        };

        $startIso = ($encounter->started_at ?? $encounter->arrived_at ?? $encounter->created_at)->toIso8601String();
        $period = ['start' => $startIso];
        if ($encounter->discharged_at) {
            $period['end'] = $encounter->discharged_at->toIso8601String();
        }

        $statusHistory = [
            [
                'status' => 'arrived',
                'period' => ['start' => ($encounter->arrived_at ?? $encounter->created_at)->toIso8601String()],
            ],
        ];
        if ($encounter->started_at) {
            $statusHistory[] = [
                'status' => 'in-progress',
                'period' => array_filter([
                    'start' => $encounter->started_at->toIso8601String(),
                    'end' => $encounter->discharged_at?->toIso8601String(),
                ]),
            ];
        }

        return [
            'resourceType' => 'Encounter',
            'identifier' => [[
                'system' => "http://sys-ids.kemkes.go.id/encounter/{$organizationId}",
                'value' => $encounter->encounter_number,
            ]],
            'status' => $fhirStatus,
            'class' => [
                'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code' => $classCode,
                'display' => $classDisplay,
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $encounter->patient?->name,
            ],
            'participant' => [[
                'type' => [[
                    'coding' => [[
                        'system' => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                        'code' => 'ATND',
                        'display' => 'attender',
                    ]],
                ]],
                'individual' => [
                    'reference' => "Practitioner/{$doctorIhs}",
                    'display' => $encounter->doctor?->name ?? 'Dokter Jaga',
                ],
            ]],
            'period' => $period,
            'location' => [[
                'location' => [
                    'reference' => "Location/{$locationId}",
                    'display' => $encounter->polyclinic?->name ?? 'Unit Layanan RS',
                ],
            ]],
            'statusHistory' => $statusHistory,
            'serviceProvider' => [
                'reference' => "Organization/{$organizationId}",
            ],
        ];
    }

    public function mapCondition(DiagnosisDetail $detail, Encounter $encounter, string $encounterSatusehatId): array
    {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);

        return [
            'resourceType' => 'Condition',
            'clinicalStatus' => [
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                    'code' => 'active',
                    'display' => 'Active',
                ]],
            ],
            'category' => [[
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/condition-category',
                    'code' => 'encounter-diagnosis',
                    'display' => 'Encounter Diagnosis',
                ]],
            ]],
            'code' => [
                'coding' => [[
                    'system' => 'http://hl7.org/fhir/sid/icd-10',
                    'code' => $detail->icd10_code,
                    'display' => $detail->icd10_name,
                ]],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $encounter->patient?->name,
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterSatusehatId}",
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function mapVitalObservations(VitalSign $vital, Encounter $encounter, string $encounterSatusehatId): array
    {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);
        $doctorIhs = $encounter->doctor?->ihs_number ?: ('N-SIM-' . ($encounter->doctor?->code ?? 'DOK'));
        $effective = ($vital->measured_at ?? $vital->created_at ?? now())->toIso8601String();

        $metrics = [
            ['value' => $vital->systolic_bp, 'code' => '8480-6', 'display' => 'Systolic blood pressure', 'unit' => 'mmHg', 'ucum' => 'mm[Hg]'],
            ['value' => $vital->diastolic_bp, 'code' => '8462-4', 'display' => 'Diastolic blood pressure', 'unit' => 'mmHg', 'ucum' => 'mm[Hg]'],
            ['value' => $vital->heart_rate, 'code' => '8867-4', 'display' => 'Heart rate', 'unit' => 'beats/minute', 'ucum' => '/min'],
            ['value' => $vital->respiratory_rate, 'code' => '9279-1', 'display' => 'Respiratory rate', 'unit' => 'breaths/minute', 'ucum' => '/min'],
            ['value' => $vital->temperature, 'code' => '8310-5', 'display' => 'Body temperature', 'unit' => 'C', 'ucum' => 'Cel'],
            ['value' => $vital->spo2, 'code' => '2708-6', 'display' => 'Oxygen saturation in Arterial blood', 'unit' => '%', 'ucum' => '%'],
        ];

        $observations = [];
        foreach ($metrics as $m) {
            if ($m['value'] === null || $m['value'] === '') {
                continue;
            }

            $observations[] = [
                'resourceType' => 'Observation',
                'status' => 'final',
                'category' => [[
                    'coding' => [[
                        'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                        'code' => 'vital-signs',
                        'display' => 'Vital Signs',
                    ]],
                ]],
                'code' => [
                    'coding' => [[
                        'system' => 'http://loinc.org',
                        'code' => $m['code'],
                        'display' => $m['display'],
                    ]],
                ],
                'subject' => [
                    'reference' => "Patient/{$patientIhs}",
                ],
                'encounter' => [
                    'reference' => "Encounter/{$encounterSatusehatId}",
                ],
                'performer' => [[
                    'reference' => "Practitioner/{$doctorIhs}",
                ]],
                'effectiveDateTime' => $effective,
                'issued' => $effective,
                'valueQuantity' => [
                    'value' => (float) $m['value'],
                    'unit' => $m['unit'],
                    'system' => 'http://unitsofmeasure.org',
                    'code' => $m['ucum'],
                ],
            ];
        }

        return $observations;
    }

    public function mapProcedure(Procedure $procedure, Encounter $encounter, string $encounterSatusehatId): array
    {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);
        $doctorIhs = $encounter->doctor?->ihs_number ?: ('N-SIM-' . ($encounter->doctor?->code ?? 'DOK'));
        $performed = ($procedure->performed_at ?? $procedure->created_at ?? now())->toIso8601String();

        return [
            'resourceType' => 'Procedure',
            'status' => 'completed',
            'code' => [
                'coding' => [[
                    'system' => 'http://hl7.org/fhir/sid/icd-9-cm',
                    'code' => $procedure->icd9cm_code ?: '89.03',
                    'display' => $procedure->procedure_name,
                ]],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $encounter->patient?->name,
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterSatusehatId}",
            ],
            'performedPeriod' => [
                'start' => $performed,
                'end' => $performed,
            ],
            'performer' => [[
                'actor' => [
                    'reference' => "Practitioner/{$doctorIhs}",
                    'display' => $encounter->doctor?->name ?? 'Dokter',
                ],
            ]],
        ];
    }

    public function mapMedicationRequest(
        Prescription $prescription,
        PrescriptionDetail $detail,
        Encounter $encounter,
        string $encounterSatusehatId,
        string $organizationId
    ): array {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);
        $doctorIhs = $encounter->doctor?->ihs_number ?: ('N-SIM-' . ($encounter->doctor?->code ?? 'DOK'));

        return [
            'resourceType' => 'MedicationRequest',
            'identifier' => [[
                'system' => "http://sys-ids.kemkes.go.id/prescription/{$organizationId}",
                'use' => 'official',
                'value' => $prescription->prescription_number . '-' . $detail->id,
            ]],
            'status' => $prescription->status === 'cancelled' ? 'cancelled' : 'active',
            'intent' => 'order',
            'medicationCodeableConcept' => [
                'coding' => [[
                    'system' => 'http://sys-ids.kemkes.go.id/kfa',
                    'code' => $detail->kfa_code ?: ('KFA-' . $detail->id),
                    'display' => $detail->medication_name,
                ]],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $encounter->patient?->name,
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterSatusehatId}",
            ],
            'authoredOn' => ($prescription->prescribed_at ?? now())->toIso8601String(),
            'requester' => [
                'reference' => "Practitioner/{$doctorIhs}",
                'display' => $encounter->doctor?->name ?? 'Dokter',
            ],
            'dosageInstruction' => [[
                'text' => trim($detail->frequency . ' ' . ($detail->instructions ?? '')),
            ]],
        ];
    }

    public function mapMedicationDispense(
        Prescription $prescription,
        PrescriptionDetail $detail,
        Encounter $encounter,
        string $encounterSatusehatId,
        string $organizationId,
        ?string $medRequestSatusehatId = null
    ): array {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);

        $payload = [
            'resourceType' => 'MedicationDispense',
            'identifier' => [[
                'system' => "http://sys-ids.kemkes.go.id/prescription-dispense/{$organizationId}",
                'use' => 'official',
                'value' => $prescription->prescription_number . '-DISP-' . $detail->id,
            ]],
            'status' => 'completed',
            'medicationCodeableConcept' => [
                'coding' => [[
                    'system' => 'http://sys-ids.kemkes.go.id/kfa',
                    'code' => $detail->kfa_code ?: ('KFA-' . $detail->id),
                    'display' => $detail->medication_name,
                ]],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
            ],
            'context' => [
                'reference' => "Encounter/{$encounterSatusehatId}",
            ],
            'quantity' => [
                'value' => $detail->dispensed_quantity ?: $detail->quantity,
                'unit' => $detail->medication?->unit ?? 'Tablet',
            ],
            'whenHandedOver' => ($prescription->dispensed_at ?? now())->toIso8601String(),
        ];

        if ($medRequestSatusehatId) {
            $payload['authorizingPrescription'] = [[
                'reference' => "MedicationRequest/{$medRequestSatusehatId}",
            ]];
        }

        return $payload;
    }

    public function mapServiceRequest(
        string $category,
        LaboratoryOrder|RadiologyOrder $order,
        Encounter $encounter,
        string $encounterSatusehatId,
        string $organizationId
    ): array {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);
        $doctorIhs = $encounter->doctor?->ihs_number ?: ('N-SIM-' . ($encounter->doctor?->code ?? 'DOK'));
        $firstResult = $order->results->first();

        return [
            'resourceType' => 'ServiceRequest',
            'identifier' => [[
                'system' => "http://sys-ids.kemkes.go.id/servicerequest/{$organizationId}",
                'value' => $order->order_number,
            ]],
            'status' => $order->status === 'completed' ? 'completed' : 'active',
            'intent' => 'order',
            'priority' => $order->priority === 'cito' ? 'stat' : 'routine',
            'category' => [[
                'coding' => [[
                    'system' => 'http://snomed.info/sct',
                    'code' => $category === 'LAB' ? '108252007' : '363679005',
                    'display' => $category === 'LAB' ? 'Laboratory procedure' : 'Imaging',
                ]],
            ]],
            'code' => [
                'coding' => [[
                    'system' => 'http://loinc.org',
                    'code' => $firstResult?->loinc_code ?: ($category === 'LAB' ? '58410-2' : '30746-2'),
                    'display' => $firstResult?->test_name ?? Str::title($category) . ' Order',
                ]],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterSatusehatId}",
            ],
            'occurrenceDateTime' => ($order->ordered_at ?? now())->toIso8601String(),
            'requester' => [
                'reference' => "Practitioner/{$doctorIhs}",
            ],
        ];
    }

    public function mapDiagnosticReport(
        string $category,
        LaboratoryOrder|RadiologyOrder $order,
        Encounter $encounter,
        string $encounterSatusehatId,
        string $organizationId,
        ?string $serviceRequestId = null
    ): array {
        $patientIhs = $encounter->patient?->ihs_number ?: ('P-SIM-' . $encounter->patient?->medical_record_number);
        $firstResult = $order->results->first();

        $conclusion = $category === 'LAB'
            ? $order->results->map(fn ($r) => "{$r->test_name}: {$r->result_value} {$r->unit}")->implode('; ')
            : $order->results->map(fn ($r) => "{$r->test_name}: {$r->impression}")->implode('; ');

        $payload = [
            'resourceType' => 'DiagnosticReport',
            'identifier' => [[
                'system' => "http://sys-ids.kemkes.go.id/diagnostic/{$organizationId}/report",
                'value' => $order->order_number . '-RPT',
            ]],
            'status' => 'final',
            'category' => [[
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/v2-0074',
                    'code' => $category,
                    'display' => $category === 'LAB' ? 'Laboratory' : 'Radiology',
                ]],
            ]],
            'code' => [
                'coding' => [[
                    'system' => 'http://loinc.org',
                    'code' => $firstResult?->loinc_code ?: ($category === 'LAB' ? '58410-2' : '30746-2'),
                    'display' => $firstResult?->test_name ?? 'Diagnostic Report',
                ]],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterSatusehatId}",
            ],
            'effectiveDateTime' => ($order->completed_at ?? now())->toIso8601String(),
            'issued' => ($order->completed_at ?? now())->toIso8601String(),
            'conclusion' => $conclusion ?: 'Selesai',
        ];

        if ($serviceRequestId) {
            $payload['basedOn'] = [[
                'reference' => "ServiceRequest/{$serviceRequestId}",
            ]];
        }

        return $payload;
    }
}
