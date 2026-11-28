<?php

namespace App\Models;

use App\Enums\AnswerType;
use App\Enums\SectionType;
use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['instrument_id', 'parent_id', 'code', 'title', 'type', 'answer_type', 'position', 'depth', 'metadata'])]
class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SectionType::class,
            'answer_type' => AnswerType::class,
            'metadata' => 'array',
        ];
    }

    /**
     * Instrumento ao qual a seção pertence.
     *
     * @return BelongsTo<Instrument, $this>
     */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    /**
     * Seção pai (auto-relacionamento). Nulo para as raízes da árvore.
     *
     * @return BelongsTo<Section, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'parent_id');
    }

    /**
     * Seções filhas, na ordem em que aparecem no instrumento.
     *
     * @return HasMany<Section, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Section::class, 'parent_id')->orderBy('position');
    }

    /**
     * Indica se a seção é uma folha que recebe resposta (padrão Composite).
     */
    public function acceptsAnswer(): bool
    {
        return $this->answer_type !== AnswerType::None;
    }

    /**
     * Respostas dadas a esta seção, uma por relatório.
     *
     * @return HasMany<Answer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }
}
