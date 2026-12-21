<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\LaboratoryOrder;
use App\Models\LaboratoryResult;
use App\Models\Medication;
use App\Models\Prescription;
use App\Models\RadiologyOrder;
use App\Models\RadiologyResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupportFulfillmentService
{
    public function verifyPrescription(Prescription $prescription, User $actor): Prescription
    {
        if ($prescription->status !== 'pending') {
            throw ValidationException::withMessages([
                'prescription' => 'Hanya resep berstatus Menunggu yang dapat diverifikasi.',
            ]);
        }

        $prescription->update([
            'status' => 'verified',
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'support_pharmacy',
            "Verifikasi resep {$prescription->prescription_number}",
            $prescription
        );

        return $prescription->fresh();
    }

    /**
     * @param  array<int, int>  $dispenseQuantities  Map of prescription_detail_id => qty
     */
    public function dispensePrescription(Prescription $prescription, array $dispenseQuantities, User $actor): Prescription
    {
        return DB::transaction(function () use ($prescription, $dispenseQuantities, $actor): Prescription {
            $prescription->load('details');

            if ($prescription->status === 'dispensed') {
                throw ValidationException::withMessages([
                    'prescription' => 'Resep ini sudah diserahkan (dispensed).',
                ]);
            }

            if ($prescription->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'prescription' => 'Resep yang sudah dibatalkan tidak dapat diserahkan.',
                ]);
            }

            foreach ($prescription->details as $detail) {
                $qtyToDispense = isset($dispenseQuantities[$detail->id])
                    ? max(0, (int) $dispenseQuantities[$detail->id])
                    : $detail->quantity;

                if ($detail->medication_id && $qtyToDispense > 0) {
                    $med = Medication::query()->lockForUpdate()->find($detail->medication_id);
                    if ($med) {
                        if ($med->stock < $qtyToDispense) {
                            throw ValidationException::withMessages([
                                'stock' => "Stok obat {$med->name} tidak mencukupi (tersedia: {$med->stock}, diminta: {$qtyToDispense}).",
                            ]);
                        }
                        $med->decrement('stock', $qtyToDispense);
                    }
                }

                $detail->update([
                    'dispensed_quantity' => $qtyToDispense,
                ]);
            }

            $prescription->update([
                'status' => 'dispensed',
                'verified_by' => $prescription->verified_by ?? $actor->id,
                'verified_at' => $prescription->verified_at ?? now(),
                'dispensed_by' => $actor->id,
                'dispensed_at' => now(),
            ]);

            AuditService::log(
                AuditAction::UPDATE,
                'support_pharmacy',
                "Dispensing & penyerahan resep {$prescription->prescription_number}",
                $prescription
            );

            return $prescription->fresh('details');
        });
    }

    public function cancelPrescription(Prescription $prescription, User $actor): Prescription
    {
        if ($prescription->status === 'dispensed') {
            throw ValidationException::withMessages([
                'prescription' => 'Resep yang sudah diserahkan tidak dapat dibatalkan.',
            ]);
        }

        $prescription->update(['status' => 'cancelled']);

        AuditService::log(
            AuditAction::UPDATE,
            'support_pharmacy',
            "Membatalkan resep {$prescription->prescription_number} oleh {$actor->name}",
            $prescription
        );

        return $prescription->fresh();
    }

    public function markLabSampleTaken(LaboratoryOrder $order, User $actor): LaboratoryOrder
    {
        if ($order->status !== 'ordered') {
            throw ValidationException::withMessages([
                'order' => 'Status order tidak valid untuk pengambilan sampel.',
            ]);
        }

        $order->update([
            'status' => 'sample_taken',
            'processed_by' => $actor->id,
            'sample_taken_at' => now(),
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'support_lab',
            "Pengambilan sampel order lab {$order->order_number}",
            $order
        );

        return $order->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $resultsData  Map of laboratory_result_id => fields
     */
    public function saveLabResults(LaboratoryOrder $order, array $resultsData, User $actor): LaboratoryOrder
    {
        return DB::transaction(function () use ($order, $resultsData, $actor): LaboratoryOrder {
            $order->load('results');

            foreach ($order->results as $result) {
                $input = $resultsData[$result->id] ?? null;
                if (! is_array($input)) {
                    continue;
                }

                $result->update([
                    'result_value' => $input['result_value'] ?? $result->result_value,
                    'is_abnormal' => (bool) ($input['is_abnormal'] ?? false),
                    'interpretation' => $input['interpretation'] ?? null,
                    'notes' => $input['notes'] ?? null,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);
            }

            $order->update([
                'status' => 'completed',
                'processed_by' => $actor->id,
                'sample_taken_at' => $order->sample_taken_at ?? now(),
                'completed_at' => now(),
            ]);

            AuditService::log(
                AuditAction::UPDATE,
                'support_lab',
                "Menyelesaikan input hasil laboratorium {$order->order_number}",
                $order
            );

            return $order->fresh('results');
        });
    }

    public function markRadiologyInProgress(RadiologyOrder $order, User $actor): RadiologyOrder
    {
        if ($order->status !== 'ordered') {
            throw ValidationException::withMessages([
                'order' => 'Status order tidak valid untuk memulai pemeriksaan.',
            ]);
        }

        $order->update([
            'status' => 'in_progress',
            'processed_by' => $actor->id,
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'support_radiology',
            "Memulai pemeriksaan radiologi {$order->order_number}",
            $order
        );

        return $order->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $resultsData  Map of radiology_result_id => fields
     */
    public function saveRadiologyResults(RadiologyOrder $order, array $resultsData, User $actor): RadiologyOrder
    {
        return DB::transaction(function () use ($order, $resultsData, $actor): RadiologyOrder {
            $order->load('results');

            foreach ($order->results as $result) {
                $input = $resultsData[$result->id] ?? null;
                if (! is_array($input)) {
                    continue;
                }

                $result->update([
                    'findings' => $input['findings'] ?? $result->findings,
                    'impression' => $input['impression'] ?? $result->impression,
                    'recommendation' => $input['recommendation'] ?? $result->recommendation,
                    'radiologist_name' => $input['radiologist_name'] ?? $actor->name,
                    'reported_by' => $actor->id,
                    'reported_at' => now(),
                ]);
            }

            $order->update([
                'status' => 'completed',
                'processed_by' => $actor->id,
                'completed_at' => now(),
            ]);

            AuditService::log(
                AuditAction::UPDATE,
                'support_radiology',
                "Menyelesaikan expertise radiologi {$order->order_number}",
                $order
            );

            return $order->fresh('results');
        });
    }
}
