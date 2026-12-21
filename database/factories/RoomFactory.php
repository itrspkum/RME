<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_code' => 'RM-' . fake()->unique()->numerify('###'),
            'name' => 'Ruang ' . fake()->word() . ' ' . fake()->numberBetween(101, 399),
            'room_type' => 'rawat_inap',
            'ward_name' => 'Paviliun Anggrek',
            'class_name' => 'Kelas 1',
            'floor' => 'Lantai 2',
            'bed_capacity' => 2,
            'occupied_beds' => 0,
            'daily_tariff' => 450000,
            'is_active' => true,
        ];
    }
}
