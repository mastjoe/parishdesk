<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Society;
use App\Models\User;

class SocietyPolicy
{
    /**
     * Determine whether the user can list the societies in the admin.
     */
    public function viewAny(User $user): bool
    {
        return $user->canAny([Permission::SocietiesView, Permission::SocietiesCreate, Permission::SocietiesUpdate, Permission::SocietiesDelete]);
    }

    /**
     * Determine whether the user can open a society in the admin.
     */
    public function view(User $user, Society $society): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can add a society.
     */
    public function create(User $user): bool
    {
        return $user->can(Permission::SocietiesCreate);
    }

    /**
     * Determine whether the user can change a society, its members, its
     * offices and who holds them.
     */
    public function update(User $user, Society $society): bool
    {
        return $user->can(Permission::SocietiesUpdate);
    }

    /**
     * Determine whether the user can delete a society.
     */
    public function delete(User $user, Society $society): bool
    {
        return $user->can(Permission::SocietiesDelete);
    }

    /**
     * Determine whether the user leads the society, so they can keep its
     * membership list from the portal. Anyone holding one of its offices
     * today leads it.
     */
    public function lead(User $user, Society $society): bool
    {
        return $society->is_active && $society->isLedBy($user->member);
    }
}
