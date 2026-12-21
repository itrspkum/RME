<?php

namespace App\Models;

use App\Traits\HasEncryptedNik;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasEncryptedNik, HasFactory, SoftDeletes;

    protected $fillable = [
        'medical_record_number',
        'nik',
        'nik_hash',
        'ihs_number',
        'name',
        'birth_place',
        'birth_date',
        'gender',
        'blood_type',
        'marital_status',
        'religion',
        'education',
        'occupation',
        'phone',
        'email',
        'address',
        'rt',
        'rw',
        'village_name',
        'district_name',
        'regency_name',
        'province_name',
        'postal_code',
        'insurance_type',
        'insurance_number',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'allergy_notes',
        'is_active',
    ];

    protected $hidden = [
        'nik_hash',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'insurance_number' => 'encrypted',
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getAgeTextAttribute(): string
    {
        if (! $this->birth_date) {
            return '-';
        }

        $diff = Carbon::parse($this->birth_date)->diff(Carbon::now());

        if ($diff->y > 0) {
            return "{$diff->y} thn {$diff->m} bln";
        }

        return "{$diff->m} bln {$diff->d} hr";
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }
}
