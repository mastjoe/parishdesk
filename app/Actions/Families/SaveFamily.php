<?php

namespace App\Actions\Families;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * Creates, updates or deletes a family.
 */
class SaveFamily
{
    /**
     * Save the family's details. A new family also takes in the members
     * picked for it.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array{member_id: int, family_role: FamilyRole}>  $members
     */
    public function handle(array $data, array $members = [], ?Family $family = null): Family
    {
        if ($family !== null) {
            $family->update($data);

            return $family;
        }

        return DB::transaction(function () use ($data, $members): Family {
            $family = Family::query()->create($data);
            $people = Member::query()->findMany(array_column($members, 'member_id'))->keyBy('id');

            foreach ($members as $row) {
                $family->addMember($people[$row['member_id']], $row['family_role']);
            }

            return $family;
        });
    }

    /**
     * Delete the family. Its members stay in the register without a family.
     */
    public function delete(Family $family): void
    {
        DB::transaction(function () use ($family): void {
            $family->members()->each(fn (Member $member) => $member->update(['family_id' => null, 'family_role' => null]));
            $family->delete();
        });
    }
}
