<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Qualquer usuário autenticado (admin, colaborador ou revisor) lista os relatórios.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Qualquer usuário autenticado visualiza um relatório.
     */
    public function view(User $user, Report $report): bool
    {
        return true;
    }

    /**
     * Só o administrador da comissão abre um novo relatório.
     */
    public function create(User $user): bool
    {
        return $user->role === Role::Admin;
    }
}
