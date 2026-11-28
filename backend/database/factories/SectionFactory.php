<?php

namespace Database\Factories;

use App\Enums\AnswerType;
use App\Enums\SectionType;
use App\Models\Instrument;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    /**
     * Por padrão: uma folha de texto (subcritério).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instrument_id' => Instrument::factory(),
            'parent_id' => null,
            'code' => fake()->unique()->numerify('#.#.#.##'),
            'title' => fake()->sentence(8),
            'type' => SectionType::SubCriterion,
            'answer_type' => AnswerType::Text,
            'position' => fake()->numberBetween(1, 99),
            'depth' => 3,
            'metadata' => null,
        ];
    }

    /**
     * Requisito legal: raiz com resposta Sim / Não / Não se aplica.
     */
    public function legalRequirement(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => SectionType::LegalRequirement,
            'answer_type' => AnswerType::Ternary,
            'depth' => 0,
        ]);
    }

    /**
     * Nó agrupador (eixo, indicador ou critério com filhos): não recebe resposta.
     */
    public function grouping(SectionType $type = SectionType::Axis): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
            'answer_type' => AnswerType::None,
        ]);
    }

    /**
     * Filho de outra seção, no mesmo instrumento e um nível abaixo.
     */
    public function childOf(Section $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'instrument_id' => $parent->instrument_id,
            'parent_id' => $parent->id,
            'depth' => $parent->depth + 1,
        ]);
    }
}
