<?php

namespace App\Policies;

use App\Models\UniversitySystem;
use App\Models\User;

/** System authorization only: logging in to the target system is still that system's job. */
class UniversitySystemPolicy
{
    public function view(User $user, UniversitySystem $system): bool
    {
        return $system->isAccessibleBy($user);
    }

    public function launch(User $user, UniversitySystem $system): bool
    {
        return $system->status === 'active' && $system->isAccessibleBy($user);
    }
}
