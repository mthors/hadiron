<?php

namespace App\Domain\Reporting\Policies;

use App\Domain\Reporting\Models\ReportExport;
use App\Models\User;

class ReportExportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'HR Administrator',
            'Supervisor',
        ]);
    }

    public function view(User $user, ReportExport $export): bool
    {
        return $user->hasRole('Company Administrator')
            || $export->requested_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function download(User $user, ReportExport $export): bool
    {
        return $user->hasRole('Company Administrator')
            || $export->requested_by === $user->id;
    }

    public function delete(User $user, ReportExport $export): bool
    {
        return false;
    }
}
