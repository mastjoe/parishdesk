<?php

namespace App\Http\Controllers\Admin\Societies;

use App\Actions\Societies\ManageSocietyMembers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Societies\SaveSocietyMemberRequest;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SocietyMemberController extends Controller
{
    /**
     * Add a member to the society.
     */
    public function store(SaveSocietyMemberRequest $request, Society $society, ManageSocietyMembers $members): RedirectResponse
    {
        $member = Member::query()->findOrFail($request->integer('member_id'));
        $members->join($society, $member, $request->joinedOn());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name joined :society.', ['name' => $member->full_name, 'society' => $society->name])]);

        return back();
    }

    /**
     * Change when a member joined or left the society.
     */
    public function update(SaveSocietyMemberRequest $request, Society $society, SocietyMembership $membership, ManageSocietyMembers $members): RedirectResponse
    {
        $members->update($membership, $request->joinedOn(), $request->leftOn());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Membership saved.')]);

        return back();
    }

    /**
     * Remove a membership entered by mistake.
     */
    public function destroy(Society $society, SocietyMembership $membership, ManageSocietyMembers $members): RedirectResponse
    {
        Gate::authorize('update', $society);

        $members->remove($membership);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Membership removed.')]);

        return back();
    }
}
