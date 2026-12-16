<?php

namespace App\Domain\Audit\Policies;

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['System Administrator', 'Company Administrator']);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->hasAnyRole(['System Administrator', 'Company Administrator']);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
