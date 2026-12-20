<?php

namespace App\Policies;

use App\Enums\MassIntentionStatus;
use App\Enums\Permission;
use App\Models\MassIntention;
use App\Models\User;

class MassIntentionPolicy
{
    /**
     * Determine whether the user can see the intentions booked for each Mass.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::MassesIntentionsView) || $user->can(Permission::MassesIntentionsManage);
    }

    /**
     * Determine whether the user can book an intention at the office.
     */
    public function create(User $user): bool
    {
        return $user->can(Permission::MassesIntentionsManage);
    }

    /**
     * Determine whether the user can schedule, offer or cancel an intention
     * that is still open.
     */
    public function handle(User $user, MassIntention $intention): bool
    {
        return in_array($intention->status, [MassIntentionStatus::Requested, MassIntentionStatus::Scheduled], true)
            && $user->can(Permission::MassesIntentionsManage);
    }

    /**
     * Determine whether the user can withdraw an intention they booked from
     * the portal, while the office has not scheduled it yet.
     */
    public function cancel(User $user, MassIntention $intention): bool
    {
        return $intention->isRequested() && $intention->requested_by === $user->id;
    }
}
