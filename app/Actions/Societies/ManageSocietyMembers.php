<?php

namespace App\Actions\Societies;

use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyMembership;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds members to a society, records when they leave, and removes
 * memberships entered by mistake.
 */
class ManageSocietyMembers
{
    /**
     * Add the member to the society.
     *
     * @throws ValidationException When the member already belongs to it
     */
    public function join(Society $society, Member $member, ?CarbonInterface $joinedOn): SocietyMembership
    {
        if ($this->currentMembership($society, $member) !== null) {
            throw ValidationException::withMessages(['member_id' => __(':name already belongs to :society.', ['name' => $member->full_name, 'society' => $society->name])]);
        }

        return $society->memberships()->create(['member_id' => $member->id, 'joined_on' => $joinedOn]);
    }

    /**
     * Make sure the member belongs to the society, adding them from the
     * given day when they do not.
     */
    public function ensureMember(Society $society, Member $member, CarbonInterface $joinedOn): void
    {
        if ($this->currentMembership($society, $member) === null) {
            $society->memberships()->create(['member_id' => $member->id, 'joined_on' => $joinedOn]);
        }
    }

    /**
     * Change when the member joined and left. Leaving also ends any office
     * the member held in the society on that day.
     *
     * @throws ValidationException When the dates are the wrong way round
     */
    public function update(SocietyMembership $membership, ?CarbonInterface $joinedOn, ?CarbonInterface $leftOn): SocietyMembership
    {
        if ($joinedOn !== null && $leftOn !== null && $leftOn->lt($joinedOn)) {
            throw ValidationException::withMessages(['left_on' => __('The day they left cannot be before the day they joined.')]);
        }

        return DB::transaction(function () use ($membership, $joinedOn, $leftOn): SocietyMembership {
            $membership->update(['joined_on' => $joinedOn, 'left_on' => $leftOn]);

            if ($leftOn !== null) {
                $this->endOffices($membership, $leftOn);
            }

            return $membership;
        });
    }

    /**
     * Record that the member left the society on the given day.
     *
     * @throws ValidationException When they left before they joined
     */
    public function leave(SocietyMembership $membership, CarbonInterface $leftOn): SocietyMembership
    {
        return $this->update($membership, $membership->joined_on, $leftOn);
    }

    /**
     * Remove a membership entered by mistake. The member's offices in the
     * society stay in the leadership history.
     */
    public function remove(SocietyMembership $membership): void
    {
        $membership->delete();
    }

    /**
     * Get the member's running membership of the society, if any.
     */
    private function currentMembership(Society $society, Member $member): ?SocietyMembership
    {
        return $society->memberships()->current()->where('member_id', $member->id)->first();
    }

    /**
     * End the offices the member still holds in the society on the day they left.
     */
    private function endOffices(SocietyMembership $membership, CarbonInterface $leftOn): void
    {
        $membership->society->terms()
            ->where('member_id', $membership->member_id)
            ->where('started_on', '<=', $leftOn)
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhere('ended_on', '>', $leftOn))
            ->get()
            ->each->update(['ended_on' => $leftOn]);
    }
}
