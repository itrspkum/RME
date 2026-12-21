<?php

namespace Database\Seeders;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\Room;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Database\Seeder;

class RegistrationSeeder extends Seeder
{
    public function run(): void
    {
        if (Registration::withTrashed()->exists()) {
            return;
        }

        $admisi = User::query()->where('username', 'admisi.rina')->first()
            ?? User::query()->first();

        if (! $admisi) {
            return;
        }

        $service = app(RegistrationService::class);
        $patients = Patient::query()->orderBy('medical_record_number')->get()->keyBy('medical_record_number');
        $polyclinics = Polyclinic::query()->pluck('id', 'code');
        $doctors = Doctor::query()->pluck('id', 'code');
        $rooms = Room::query()->pluck('id', 'room_code');

        if ($patients->has('000001') && $polyclinics->has('POL-INT')) {
            $reg1 = $service->register([
                'patient_mode' => 'existing',
                'patient_id' => $patients['000001']->id,
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::RAWAT_JALAN->value,
                'polyclinic_id' => $polyclinics['POL-INT'],
                'doctor_id' => $doctors['DOK-001'] ?? null,
                'room_id' => $rooms['R-POL-02'] ?? null,
                'payment_type' => 'BPJS',
                'sep_number' => '0301R0011226V000001',
                'chief_complaint_initial' => 'Kontrol hipertensi dan gula darah rutin',
            ], $admisi->id);

            $service->updateStatus($reg1, EncounterStatus::IN_PROGRESS);
        }

        if ($patients->has('000002') && $polyclinics->has('IGD')) {
            $service->register([
                'patient_mode' => 'existing',
                'patient_id' => $patients['000002']->id,
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::IGD->value,
                'polyclinic_id' => $polyclinics['IGD'],
                'doctor_id' => $doctors['DOK-002'] ?? null,
                'room_id' => $rooms['R-IGD-02'] ?? null,
                'payment_type' => 'BPJS',
                'chief_complaint_initial' => 'Demam tinggi sejak 2 hari disertai nyeri ulu hati',
            ], $admisi->id);
        }

        if ($patients->has('000003') && $rooms->has('R-K1-01')) {
            $reg3 = $service->register([
                'patient_mode' => 'existing',
                'patient_id' => $patients['000003']->id,
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::RAWAT_INAP->value,
                'polyclinic_id' => $polyclinics['POL-INT'] ?? null,
                'doctor_id' => $doctors['DOK-001'] ?? null,
                'room_id' => $rooms['R-K1-01'],
                'payment_type' => 'Umum',
                'chief_complaint_initial' => 'Observasi demam tifoid rawat inap',
            ], $admisi->id);

            $service->updateStatus($reg3, EncounterStatus::IN_PROGRESS);
        }
    }
}
