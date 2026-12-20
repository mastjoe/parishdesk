<?php

namespace App\Support\Societies;

use App\Enums\SocietyCategory;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyLeadershipTerm;
use App\Models\SocietyMembership;
use App\Models\SocietyPosition;
use App\Support\People\MemberPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shapes societies, their members and their leaders into the props the
 * Vue pages expect.
 */
class SocietyPresenter
{
    /**
     * The relations a society row needs, for eager loading.
     *
     * @return list<string>
     */
    public static function rowRelations(): array
    {
        return ['currentTerms.position', 'currentTerms.member.media'];
    }

    /**
     * Count the society's current members, for withCount().
     *
     * @return array<string, \Closure(Builder<SocietyMembership>): void>
     */
    public static function memberCount(): array
    {
        return ['currentMemberships as members_count' => function (Builder $query): void {
            $query->whereHas('member');
        }];
    }

    /**
     * Get the row shown in the list of societies.
     *
     * @return array<string, mixed>
     */
    public static function row(Society $society): array
    {
        return [
            'id' => $society->id,
            'name' => $society->name,
            'category' => $society->category->value,
            'categoryLabel' => $society->category->label(),
            'description' => $society->description,
            'patron' => $society->patron,
            'meetingSchedule' => $society->meeting_schedule,
            'isActive' => $society->is_active,
            'membersCount' => (int) $society->getAttribute('members_count'),
            'leaders' => $society->currentTerms
                ->sortBy(fn (SocietyLeadershipTerm $term): array => [$term->position->sort_order, $term->position->id])
                ->map(fn (SocietyLeadershipTerm $term): array => [
                    'office' => $term->position->title,
                    'member' => MemberPresenter::summary($term->member),
                ])
                ->values(),
        ];
    }

    /**
     * Get the fields the society form works with.
     *
     * @return array<string, string|bool|int|null>
     */
    public static function form(Society $society): array
    {
        return [
            'id' => $society->id,
            'name' => $society->name,
            'category' => $society->category->value,
            'description' => $society->description,
            'patron' => $society->patron,
            'meeting_schedule' => $society->meeting_schedule,
            'is_active' => $society->is_active,
        ];
    }

    /**
     * Get each office with whoever holds it and everyone who held it.
     *
     * @param  Collection<int, SocietyPosition>  $positions
     * @return array<int, array<string, mixed>>
     */
    public static function offices(Collection $positions): array
    {
        return $positions->map(fn (SocietyPosition $position): array => [
            'id' => $position->id,
            'title' => $position->title,
            'holder' => ($holder = $position->terms->first(fn (SocietyLeadershipTerm $term): bool => $term->isCurrent())) !== null
                ? self::term($holder)
                : null,
            'terms' => $position->terms->map(fn (SocietyLeadershipTerm $term): array => self::term($term))->values(),
        ])->values()->all();
    }

    /**
     * Get one term in an office.
     *
     * @return array<string, mixed>
     */
    public static function term(SocietyLeadershipTerm $term): array
    {
        return [
            'id' => $term->id,
            'positionId' => $term->society_position_id,
            'member' => MemberPresenter::summary($term->member),
            'startedOn' => $term->started_on->toDateString(),
            'endedOn' => $term->ended_on?->toDateString(),
            'electedOn' => $term->elected_on?->toDateString(),
            'notes' => $term->notes,
            'isCurrent' => $term->isCurrent(),
        ];
    }

    /**
     * Get one membership, with the offices the member holds today.
     *
     * @param  Collection<int, SocietyLeadershipTerm>  $currentTerms  The society's running terms
     * @return array<string, mixed>
     */
    public static function membership(SocietyMembership $membership, Collection $currentTerms): array
    {
        return [
            'id' => $membership->id,
            'member' => MemberPresenter::summary($membership->member),
            'joinedOn' => $membership->joined_on?->toDateString(),
            'leftOn' => $membership->left_on?->toDateString(),
            'isCurrent' => $membership->isCurrent(),
            'offices' => $currentTerms
                ->where('member_id', $membership->member_id)
                ->map(fn (SocietyLeadershipTerm $term): string => $term->position->title)
                ->values(),
        ];
    }

    /**
     * Get the societies a member belongs or belonged to, each with the
     * offices they held in it, current memberships first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forMember(Member $member): array
    {
        $terms = $member->leadershipTerms()->with('position')->orderByDesc('started_on')->get()->groupBy('society_id');

        return $member->societyMemberships()->with('society')->orderByDesc('joined_on')->get()
            ->groupBy('society_id')
            ->map(function (Collection $memberships) use ($terms): array {
                /** @var SocietyMembership $latest */
                $latest = $memberships->first();

                return [
                    'id' => $latest->society_id,
                    'name' => $latest->society->name,
                    'categoryLabel' => $latest->society->category->label(),
                    'isDeleted' => $latest->society->trashed(),
                    'joinedOn' => $latest->joined_on?->toDateString(),
                    'leftOn' => $latest->left_on?->toDateString(),
                    'isCurrent' => $latest->isCurrent(),
                    'offices' => ($terms->get($latest->society_id) ?? collect())->map(fn (SocietyLeadershipTerm $term): array => [
                        'title' => $term->position->title,
                        'startedOn' => $term->started_on->toDateString(),
                        'endedOn' => $term->ended_on?->toDateString(),
                        'isCurrent' => $term->isCurrent(),
                    ])->values(),
                ];
            })
            ->sortByDesc('isCurrent')
            ->values()
            ->all();
    }

    /**
     * Get the options the society pages offer.
     *
     * @return array{categories: list<array{value: string, label: string}>}
     */
    public static function options(): array
    {
        return ['categories' => SocietyCategory::options()];
    }
}
