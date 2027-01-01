<?php

namespace Database\Factories;

use App\Enums\PatientSex;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_names' => fake()->firstName(),
            'last_names' => fake()->lastName(),
            'document_type' => null,
            'document_number' => null,
            'birth_date' => fake()->dateTimeBetween('-80 years', 'now'),
            'sex' => fake()->randomElement(PatientSex::cases()),
            'phone' => fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}
