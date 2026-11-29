<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Answer;
use App\Models\Evidence;
use App\Models\User;

class EvidencePolicy
{
    /**
     * Qualquer usuário autenticado baixa uma evidência (mesma regra de ver o relatório).
     */
    public function view(User $user, Evidence $evidence): bool
    {
        return true;
    }

    /**
     * Admin e colaborador anexam evidências, desde que o relatório não esteja finalizado.
     * Recebe a Answer porque a evidência ainda não existe: o contexto vem de quem a receberá.
     */
    public function create(User $user, Answer $answer): bool
    {
        return in_array($user->role, [Role::Admin, Role::Collaborator], true)
            && ! $answer->report->isFinished();
    }
}
