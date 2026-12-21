<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'medical_record_number' => str_pad((string) fake()->unique()->numberBetween(100, 999999), 6, '0', STR_PAD_LEFT),
            'nik' => fake()->unique()->numerify('3171############'),
            'name' => fake()->name(),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-75 years', '-1 year')->format('Y-m-d'),
            'gender' => fake()->randomElement(['L', 'P']),
            'blood_type' => fake()->randomElement(['A', 'B', 'AB', 'O']),
            'marital_status' => fake()->randomElement(['Belum Kawin', 'Kawin', 'Cerai Hidup']),
            'religion' => fake()->randomElement(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha']),
            'phone' => '08' . fake()->numerify('1#########'),
            'address' => fake()->streetAddress(),
            'regency_name' => 'Jakarta Pusat',
            'province_name' => 'DKI Jakarta',
            'insurance_type' => fake()->randomElement(['BPJS', 'Umum']),
            'is_active' => true,
        ];
    }
}
