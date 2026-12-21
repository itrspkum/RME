<?php

namespace Database\Factories;

use App\Models\Polyclinic;
use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'polyclinic_id' => Polyclinic::factory(),
            'code' => 'DR-' . fake()->unique()->numerify('####'),
            'name' => 'dr. ' . fake()->name(),
            'specialization' => 'Dokter Umum',
            'nik' => fake()->unique()->numerify('3171############'),
            'nip' => fake()->numerify('198#########'),
            'sip' => '503/SIP-DR/2026/' . fake()->numerify('#####'),
            'str_number' => fake()->numerify('3111100#########'),
            'phone' => fake()->numerify('0812########'),
            'email' => fake()->unique()->safeEmail(),
            'consultation_fee' => 150000,
            'is_active' => true,
        ];
    }
}
