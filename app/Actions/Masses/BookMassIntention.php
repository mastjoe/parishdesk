<?php

namespace App\Actions\Masses;

use App\Enums\MassIntentionStatus;
use App\Enums\MassIntentionType;
use App\Models\MassIntention;
use App\Models\MassSchedule;
use App\Models\Member;
use App\Models\User;
use App\Support\Money\Money;
use App\Support\Numbering\NumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Books a Mass intention, from the portal or at the office, or lets the
 * member who booked it withdraw it before the office schedules it.
 */
class BookMassIntention
{
    public function __construct(
        private NumberGenerator $numbers,
    ) {}

    /**
     * Book the intention with its own number.
     *
     * A member's booking waits as requested until the office schedules it.
     * A booking the office takes is scheduled straight away.
     *
     * @param  array{type: MassIntentionType, intention: string, mass_date: CarbonImmutable, mass_schedule_id: int|null, stipend: Money|null, requester_name: string}  $data
     *
     * @throws ValidationException
     */
    public function handle(User $bookedBy, array $data, ?Member $member = null, bool $byOffice = false): MassIntention
    {
        $mass = self::massOn($data['mass_date'], $data['mass_schedule_id']);

        return DB::transaction(function () use ($bookedBy, $data, $member, $byOffice, $mass): MassIntention {
            $intention = new MassIntention([
                ...$data,
                'mass_schedule_id' => $mass?->id,
                'member_id' => $member?->id,
                'requested_by' => $byOffice ? null : $bookedBy->id,
                'status' => $byOffice ? MassIntentionStatus::Scheduled : MassIntentionStatus::Requested,
                'handled_by' => $byOffice ? $bookedBy->id : null,
                'scheduled_at' => $byOffice ? now() : null,
            ]);
            $intention->intention_no = $this->numbers->next(MassIntention::NUMBER_SEQUENCE, MassIntention::NUMBER_FORMAT, resetsYearly: true);
            $intention->save();

            return $intention;
        });
    }

    /**
     * Withdraw an intention the office has not scheduled yet.
     *
     * @throws ValidationException
     */
    public function withdraw(MassIntention $intention): void
    {
        DB::transaction(function () use ($intention): void {
            $locked = MassIntention::query()->lockForUpdate()->findOrFail($intention->id);

            if (! $locked->isRequested()) {
                throw ValidationException::withMessages(['intention' => __('The parish office has already scheduled this intention.')]);
            }

            $locked->update(['status' => MassIntentionStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => __('Withdrawn by the member.')]);
        });
    }

    /**
     * Find the chosen Mass and check it is celebrated on the date. No Mass
     * chosen leaves the time to the office.
     *
     * @throws ValidationException
     */
    public static function massOn(CarbonImmutable $date, ?int $massId): ?MassSchedule
    {
        if ($massId === null) {
            return null;
        }

        $mass = MassSchedule::query()->active()->find($massId);

        if ($mass === null || ! $mass->fallsOn($date)) {
            throw ValidationException::withMessages(['mass_schedule_id' => __('Choose a Mass celebrated on :day.', ['day' => $date->format('l')])]);
        }

        return $mass;
    }
}
