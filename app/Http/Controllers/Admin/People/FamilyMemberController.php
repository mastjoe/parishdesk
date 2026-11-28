<?php

namespace App\Http\Controllers\Admin\People;

use App\Actions\Families\ManageFamilyMembers;
use App\Enums\FamilyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\People\AddFamilyMemberRequest;
use App\Http\Requests\Admin\People\UpdateFamilyMemberRequest;
use App\Models\Family;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class FamilyMemberController extends Controller
{
    /**
     * Add a member to the family, moving them from any other family.
     */
    public function store(AddFamilyMemberRequest $request, Family $family, ManageFamilyMembers $manage): RedirectResponse
    {
        $member = Member::query()->findOrFail($request->integer('member_id'));

        $moved = $manage->add($family, $member, $request->enum('family_role', FamilyRole::class) ?? FamilyRole::Other);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $moved
                ? __(':name moved into :family.', ['name' => $member->full_name, 'family' => $family->name])
                : __(':name added to :family.', ['name' => $member->full_name, 'family' => $family->name]),
        ]);

        return back();
    }

    /**
     * Change a member's role in the family.
     */
    public function update(UpdateFamilyMemberRequest $request, Family $family, Member $member, ManageFamilyMembers $manage): RedirectResponse
    {
        $manage->changeRole($member, $request->enum('family_role', FamilyRole::class));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Family role updated.')]);

        return back();
    }

    /**
     * Take a member out of the family. They stay in the register.
     */
    public function destroy(Family $family, Member $member, ManageFamilyMembers $manage): RedirectResponse
    {
        Gate::authorize('update', $family);
        abort_unless($member->family_id === $family->id, 404);

        $manage->remove($member);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed from the family.', ['name' => $member->full_name])]);

        return back();
    }
}
