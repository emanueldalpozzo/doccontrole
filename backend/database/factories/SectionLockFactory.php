<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\Section;
use App\Models\SectionLock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SectionLock>
 */
class SectionLockFactory extends Factory
{
    /**
     * Por padrão: bloqueio ativo por 15 minutos, numa seção do instrumento do relatório.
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
            'user_id' => User::factory(),
            'expires_at' => now()->addMinutes(15),
        ];
    }

    /**
     * Bloqueio já vencido: pode ser assumido por outro usuário.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
