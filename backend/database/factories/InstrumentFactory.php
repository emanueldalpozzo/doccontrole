<?php

namespace Database\Factories;

use App\Models\Instrument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instrument>
 */
class InstrumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Instrumento de Avaliação Institucional Externa',
            'version' => fake()->unique()->numerify('20##'),
            'effective_from' => fake()->date(),
            'created_by' => User::factory()->admin(),
        ];
    }
}
