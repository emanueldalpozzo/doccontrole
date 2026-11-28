<?php

namespace Database\Factories;

use App\Models\Answer;
use App\Models\Evidence;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evidence>
 */
class EvidenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'answer_id' => Answer::factory(),
            'uploaded_by' => User::factory(),
            'path' => 'evidence/'.fake()->uuid().'.pdf',
            'original_name' => 'ata-reuniao-cpa.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 2_000_000),
        ];
    }
}
