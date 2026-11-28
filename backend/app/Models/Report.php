<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['instrument_id', 'created_by', 'title', 'cycle', 'status', 'deadline'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * Valores padrão em memória (espelham o default da migration).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'deadline' => 'date',
        ];
    }

    /**
     * Instrumento segundo o qual o relatório é avaliado.
     *
     * @return BelongsTo<Instrument, $this>
     */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    /**
     * Usuário que abriu o relatório.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relatório finalizado não aceita mais edições.
     */
    public function isFinished(): bool
    {
        return $this->status === ReportStatus::Finished;
    }

    /**
     * Respostas do relatório (uma por seção folha).
     *
     * @return HasMany<Answer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Bloqueios de edição ativos ou vencidos nas seções deste relatório.
     *
     * @return HasMany<SectionLock, $this>
     */
    public function locks(): HasMany
    {
        return $this->hasMany(SectionLock::class);
    }
}
