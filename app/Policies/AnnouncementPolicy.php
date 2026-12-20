<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Announcement;
use App\Models\User;

/**
 * Guards announcements in the admin. What members can read in the portal
 * follows from the audience, see Announcement::scopeVisibleTo().
 */
class AnnouncementPolicy
{
    /**
     * Determine whether the user can list announcements, drafts included.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::AnnouncementsView) || $user->can(Permission::AnnouncementsManage);
    }

    /**
     * Determine whether the user can open an announcement.
     */
    public function view(User $user, Announcement $announcement): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can write announcements.
     */
    public function create(User $user): bool
    {
        return $user->can(Permission::AnnouncementsManage);
    }

    /**
     * Determine whether the user can change an announcement.
     */
    public function update(User $user, Announcement $announcement): bool
    {
        return $user->can(Permission::AnnouncementsManage);
    }

    /**
     * Determine whether the user can remove an announcement.
     */
    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->can(Permission::AnnouncementsManage);
    }
}
