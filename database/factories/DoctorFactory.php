<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_names' => fake()->firstName(),
            'last_names' => fake()->lastName(),
            'license_number' => null,
            'specialty' => null,
            'phone' => fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'is_active' => true,
        ];
    }
}
