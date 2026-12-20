<?php

namespace App\Actions\Families;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\Member;

/**
 * Adds members to a family, changes their role in it, or takes them out.
 */
class ManageFamilyMembers
{
    /**
     * Add the member to the family, moving them from any other family.
     *
     * @return bool Whether the member was moved from another family
     */
    public function add(Family $family, Member $member, FamilyRole $role): bool
    {
        $moved = $member->family_id !== null && $member->family_id !== $family->id;

        $family->addMember($member, $role);

        return $moved;
    }

    /**
     * Change the member's role in their family.
     */
    public function changeRole(Member $member, FamilyRole $role): void
    {
        $member->update(['family_role' => $role]);
    }

    /**
     * Take the member out of their family. They stay in the register.
     */
    public function remove(Member $member): void
    {
        $member->update(['family_id' => null, 'family_role' => null]);
    }
}
