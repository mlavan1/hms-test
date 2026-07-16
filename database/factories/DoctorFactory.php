<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorFactory extends Factory
{
    public function definition(): array
    {
        $specializations = [
            'Cardiology', 'Neurology', 'Orthopedics', 'Pediatrics',
            'Ophthalmology', 'Dentistry', 'Dermatology', 'Gynecology',
            'General Medicine', 'Surgery', 'ENT', 'Psychiatry'
        ];

        return [
            'name'                => 'Dr. ' . $this->faker->name(),
            'specialization'      => $this->faker->randomElement($specializations),
            'department'          => $this->faker->randomElement($specializations),
            'qualification'       => $this->faker->randomElement(['MBBS', 'MBBS MD', 'MBBS MS', 'MBBS PhD']),
            'registration_number' => 'REG-' . $this->faker->unique()->numerify('####'),
            'phone'               => $this->faker->phoneNumber(),
            'email'               => $this->faker->unique()->safeEmail(),
            'consultation_fee'    => $this->faker->randomElement([500, 1000, 1500, 2000, 2500, 3000]),
            'status'              => $this->faker->randomElement(['active', 'active', 'active', 'inactive']),
        ];
    }
}