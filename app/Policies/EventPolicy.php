<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /**
     * Determine whether the user can browse the calendar in the admin.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::EventsView) || $user->can(Permission::EventsManage);
    }

    /**
     * Determine whether the user can add events.
     */
    public function create(User $user): bool
    {
        return $user->can(Permission::EventsManage);
    }

    /**
     * Determine whether the user can change an event.
     */
    public function update(User $user, Event $event): bool
    {
        return $user->can(Permission::EventsManage);
    }

    /**
     * Determine whether the user can remove an event.
     */
    public function delete(User $user, Event $event): bool
    {
        return $user->can(Permission::EventsManage);
    }
}
