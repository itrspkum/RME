<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MedicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'OBT-' . fake()->unique()->numerify('####'),
            'kfa_code' => '9200' . fake()->numerify('####'),
            'name' => fake()->word() . ' 500 mg',
            'generic_name' => fake()->word(),
            'dosage_form' => 'Tablet',
            'strength' => '500 mg',
            'unit' => 'Tablet',
            'category' => 'Analgesik',
            'stock' => 250,
            'min_stock' => 25,
            'price' => 2500,
            'is_formulary' => true,
            'is_active' => true,
        ];
    }
}
