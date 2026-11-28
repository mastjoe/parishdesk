<?php

namespace App\Http\Controllers\Admin\People;

use App\Actions\Members\InviteMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\People\InviteMemberRequest;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MemberInvitationController extends Controller
{
    /**
     * Give the member portal access, by invitation or by linking an existing account.
     */
    public function store(InviteMemberRequest $request, Member $member, InviteMember $inviteMember): RedirectResponse
    {
        $invitation = $inviteMember->handle($request->user(), $member, $request->validated('email'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $invitation !== null
                ? __('Portal invitation sent to :email.', ['email' => $invitation->email])
                : __(':name is now linked to their existing account.', ['name' => $member->full_name]),
        ]);

        return back();
    }
}
