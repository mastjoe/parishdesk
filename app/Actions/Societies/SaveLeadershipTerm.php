<?php

namespace App\Actions\Societies;

use App\Models\Member;
use App\Models\SocietyLeadershipTerm;
use App\Models\SocietyPosition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records who held a society's offices and when. One person holds an
 * office at a time: appointing someone hands the office over from
 * whoever held it, and terms of the same office cannot overlap.
 */
class SaveLeadershipTerm
{
    public function __construct(private ManageSocietyMembers $members) {}

    /**
     * Record a term in an office. When the term starts after the current
     * holder's, theirs ends the day before. A member who takes up an office
     * today joins the society too, if they had not.
     *
     * @param  array{member_id: int, started_on: CarbonImmutable, ended_on: CarbonImmutable|null, elected_on: CarbonImmutable|null, notes: string|null}  $data
     *
     * @throws ValidationException When the term overlaps another
     */
    public function appoint(SocietyPosition $position, array $data): SocietyLeadershipTerm
    {
        return DB::transaction(function () use ($position, $data): SocietyLeadershipTerm {
            $outgoing = $position->terms()
                ->whereNull('ended_on')
                ->where('started_on', '<', $data['started_on'])
                ->first();

            $outgoing?->update(['ended_on' => $data['started_on']->subDay()]);

            $this->ensureNoOverlap($position, $data['started_on'], $data['ended_on']);

            $term = $position->terms()->create([...$data, 'society_id' => $position->society_id]);

            if ($term->isCurrent()) {
                $this->members->ensureMember($position->society, Member::query()->findOrFail($data['member_id']), $data['started_on']);
            }

            return $term;
        });
    }

    /**
     * Correct a term's holder, dates or notes.
     *
     * @param  array{member_id: int, started_on: CarbonImmutable, ended_on: CarbonImmutable|null, elected_on: CarbonImmutable|null, notes: string|null}  $data
     *
     * @throws ValidationException When the term overlaps another
     */
    public function update(SocietyLeadershipTerm $term, array $data): SocietyLeadershipTerm
    {
        $this->ensureNoOverlap($term->position, $data['started_on'], $data['ended_on'], $term);

        $term->update($data);

        return $term;
    }

    /**
     * Remove a term recorded by mistake.
     */
    public function delete(SocietyLeadershipTerm $term): void
    {
        $term->delete();
    }

    /**
     * Make sure nobody else held the office during the given period.
     *
     * @throws ValidationException
     */
    private function ensureNoOverlap(SocietyPosition $position, CarbonImmutable $startedOn, ?CarbonImmutable $endedOn, ?SocietyLeadershipTerm $ignore = null): void
    {
        $clash = $position->terms()
            ->with('member')
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->id))
            ->when($endedOn !== null, fn ($query) => $query->where('started_on', '<=', $endedOn))
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhere('ended_on', '>=', $startedOn))
            ->first();

        if ($clash !== null) {
            throw ValidationException::withMessages(['started_on' => __(':name was :office from :start. Change the dates so the terms do not overlap.', [
                'name' => $clash->member->full_name,
                'office' => $position->title,
                'start' => $clash->started_on->format('j M Y').($clash->ended_on !== null ? ' to '.$clash->ended_on->format('j M Y') : ''),
            ])]);
        }
    }
}
