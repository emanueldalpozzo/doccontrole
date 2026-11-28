<?php

namespace App\Models;

use Database\Factories\SectionLockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['report_id', 'section_id', 'user_id', 'expires_at'])]
class SectionLock extends Model
{
    /** @use HasFactory<SectionLockFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Relatório em que a seção está bloqueada.
     *
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * Seção bloqueada para edição.
     *
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * Usuário que detém o bloqueio.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Bloqueio vencido pode ser assumido por outro usuário (estaExpirado() do UML).
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * O bloqueio pertence ao usuário informado? (pertenceA() do UML)
     */
    public function isHeldBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
