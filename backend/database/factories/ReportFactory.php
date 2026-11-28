<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Instrument;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startYear = fake()->unique()->numberBetween(2000, 2090);

        return [
            'instrument_id' => Instrument::factory(),
            'created_by' => User::factory()->admin(),
            'title' => 'Relatório de Autoavaliação Institucional',
            'cycle' => $startYear.'-'.($startYear + 2),
            'status' => ReportStatus::Draft,
            'deadline' => fake()->dateTimeBetween('now', '+6 months'),
        ];
    }

    /**
     * Relatório já finalizado (não aceita mais edições).
     */
    public function finished(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReportStatus::Finished,
        ]);
    }
}
