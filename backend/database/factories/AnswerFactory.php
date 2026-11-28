<?php

namespace Database\Factories;

use App\Enums\TernaryValue;
use App\Models\Answer;
use App\Models\Report;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Answer>
 */
class AnswerFactory extends Factory
{
    /**
     * Por padrão: resposta de texto numa seção do MESMO instrumento do relatório.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'section_id' => fn (array $attributes) => Section::factory()->create([
                'instrument_id' => Report::find($attributes['report_id'])->instrument_id,
            ]),
            'updated_by' => User::factory(),
            'content' => fake()->paragraphs(2, true),
            'ternary_value' => null,
            'version' => 1,
        ];
    }

    /**
     * Resposta de requisito legal (Sim / Não / Não se aplica).
     */
    public function ternary(TernaryValue $value = TernaryValue::Yes): static
    {
        return $this->state(fn (array $attributes) => [
            'section_id' => fn (array $attributes) => Section::factory()->legalRequirement()->create([
                'instrument_id' => Report::find($attributes['report_id'])->instrument_id,
            ]),
            'content' => null,
            'ternary_value' => $value,
        ]);
    }
}
