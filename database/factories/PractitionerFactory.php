<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PractitionerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'NK-' . fake()->unique()->numerify('####'),
            'name' => fake()->name(),
            'profession' => fake()->randomElement(['Perawat', 'Bidan', 'Apoteker', 'Analis Lab', 'Radiografer']),
            'nik' => fake()->unique()->numerify('3172############'),
            'nip' => fake()->numerify('199#########'),
            'sip' => '503/SIPP/2026/' . fake()->numerify('#####'),
            'phone' => fake()->numerify('0813########'),
            'unit_name' => 'Instalasi Rawat Jalan',
            'is_active' => true,
        ];
    }
}
