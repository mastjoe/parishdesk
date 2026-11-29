<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class MassSchedulePolicy
{
    /**
     * Determine whether the user can set the weekly Mass times.
     */
    public function manage(User $user): bool
    {
        return $user->can(Permission::MassesScheduleManage);
    }
}
