<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyLeadershipTerm;
use App\Models\SocietyMembership;
use App\Support\Societies\SocietyPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SocietyController extends Controller
{
    /**
     * Show the societies the member belongs to and the offices they hold.
     */
    public function index(Request $request): Response
    {
        $member = $request->user()->member ?? abort(403);

        $memberships = $member->societyMemberships()
            ->whereHas('society')
            ->with('society')
            ->orderByDesc('joined_on')
            ->get();
        $terms = $member->leadershipTerms()->with(['position', 'society'])->latest('started_on')->get();

        return Inertia::render('portal/Societies', [
            'societies' => $memberships->filter->isCurrent()
                ->sortBy(fn (SocietyMembership $membership): string => $membership->society->name)
                ->map(fn (SocietyMembership $membership): array => [
                    'id' => $membership->society->id,
                    'name' => $membership->society->name,
                    'categoryLabel' => $membership->society->category->label(),
                    'patron' => $membership->society->patron,
                    'meetingSchedule' => $membership->society->meeting_schedule,
                    'joinedOn' => $membership->joined_on?->toDateString(),
                    'offices' => $terms
                        ->where('society_id', $membership->society_id)
                        ->filter->isCurrent()
                        ->map(fn (SocietyLeadershipTerm $term): string => $term->position->title)
                        ->values(),
                    'canLead' => $request->user()->can('lead', $membership->society),
                ])
                ->values(),
            'formerSocieties' => $memberships->reject->isCurrent()
                ->map(fn (SocietyMembership $membership): array => [
                    'id' => $membership->id,
                    'name' => $membership->society->name,
                    'joinedOn' => $membership->joined_on?->toDateString(),
                    'leftOn' => $membership->left_on?->toDateString(),
                ])
                ->values(),
            'pastOffices' => $terms
                ->reject->isCurrent()
                ->map(fn (SocietyLeadershipTerm $term): array => [
                    'id' => $term->id,
                    'office' => $term->position->title,
                    'society' => $term->society->name,
                    'startedOn' => $term->started_on->toDateString(),
                    'endedOn' => $term->ended_on?->toDateString(),
                ])
                ->values(),
        ]);
    }

    /**
     * Show the members of a society the member leads, so they can keep the
     * list up to date.
     */
    public function show(Society $society): Response
    {
        Gate::authorize('lead', $society);

        $society->load(SocietyPresenter::rowRelations())->loadCount(SocietyPresenter::memberCount());

        return Inertia::render('portal/SocietyMembers', [
            'society' => SocietyPresenter::row($society),
            'members' => $society->memberships()->current()
                ->whereHas('member')
                ->with('member.media')
                ->get()
                ->sortBy(fn (SocietyMembership $membership): string => $membership->member->last_name.' '.$membership->member->first_name)
                ->map(fn (SocietyMembership $membership): array => SocietyPresenter::membership($membership, $society->currentTerms))
                ->values(),
        ]);
    }

    /**
     * Find parishioners a leader can add to their society, by name or
     * member number. Only names are shared, not contact details.
     */
    public function candidates(Request $request, Society $society): JsonResponse
    {
        Gate::authorize('lead', $society);

        $members = Member::query()->with('media')
            ->whereDoesntHave('societyMemberships', fn (Builder $query) => $query->current()->where('society_id', $society->id))
            ->tap(function (Builder $query) use ($request): void {
                foreach (preg_split('/\s+/', trim((string) $request->string('q'))) ?: [] as $term) {
                    if ($term !== '') {
                        $query->whereAny(['first_name', 'middle_name', 'last_name', 'member_no'], 'like', '%'.addcslashes($term, '%_\\').'%');
                    }
                }
            })
            ->orderBy('last_name')->orderBy('first_name')
            ->limit(10)
            ->get()
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->full_name,
                'memberNo' => $member->member_no,
                'photoUrl' => $member->photoUrl(),
            ]);

        return response()->json(['data' => $members]);
    }
}
