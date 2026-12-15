<?php

namespace App\Domain\Organization\Policies;

use App\Domain\Organization\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator']);
    }

    public function view(User $user, Company $company): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator']);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator']);
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator']);
    }
}
