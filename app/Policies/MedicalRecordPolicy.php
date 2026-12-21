<?php

namespace App\Policies;

use App\Models\MedicalRecord;
use App\Models\User;

class MedicalRecordPolicy
{
    public function view(User $user, MedicalRecord $record): bool
    {
        return match ($record->record_type) {
            'igd' => $user->hasPermission('emr.igd.view'),
            'rawat_inap' => $user->hasPermission('emr.inpatient.view'),
            default => $user->hasPermission('emr.outpatient.view'),
        };
    }

    public function update(User $user, MedicalRecord $record): bool
    {
        if ($record->is_signed) {
            return false;
        }

        return match ($record->record_type) {
            'igd' => $user->hasPermission('emr.igd.write'),
            'rawat_inap' => $user->hasPermission('emr.inpatient.write'),
            default => $user->hasPermission('emr.outpatient.write'),
        };
    }

    public function sign(User $user, MedicalRecord $record): bool
    {
        return ! $record->is_signed && $user->hasPermission('emr.sign');
    }
}
