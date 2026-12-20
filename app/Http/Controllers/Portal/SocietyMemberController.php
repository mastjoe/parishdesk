<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Societies\ManageSocietyMembers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Societies\SaveSocietyMemberRequest;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Lets a society's leaders add members and record who has left.
 */
class SocietyMemberController extends Controller
{
    /**
     * Add a parishioner to the society.
     */
    public function store(SaveSocietyMemberRequest $request, Society $society, ManageSocietyMembers $members): RedirectResponse
    {
        $member = Member::query()->findOrFail($request->integer('member_id'));
        $members->join($society, $member, $request->joinedOn() ?? today()->toImmutable());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name joined :society.', ['name' => $member->full_name, 'society' => $society->name])]);

        return back();
    }

    /**
     * Record the day a member left the society. Officers are changed by the
     * parish office, so a leader cannot take an officer off the list.
     *
     * @throws ValidationException When the member holds an office
     */
    public function update(SaveSocietyMemberRequest $request, Society $society, SocietyMembership $membership, ManageSocietyMembers $members): RedirectResponse
    {
        if ($society->isLedBy($membership->member)) {
            throw ValidationException::withMessages(['left_on' => __(':name holds an office in the society. Ask the parish office to hand it over first.', ['name' => $membership->member->full_name])]);
        }

        $members->update($membership, $request->joinedOn(), $request->leftOn());

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->leftOn() !== null
            ? __(':name is no longer listed as a member.', ['name' => $membership->member->full_name])
            : __('Membership saved.')]);

        return back();
    }
}
