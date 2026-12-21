<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PolyclinicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'POL-' . fake()->unique()->numerify('###'),
            'name' => 'Poliklinik ' . fake()->words(2, true),
            'department' => 'Rawat Jalan',
            'floor' => 'Lantai 1',
            'daily_quota' => 50,
            'is_active' => true,
        ];
    }
}
