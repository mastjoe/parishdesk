<?php

namespace App\Actions\Masses;

use App\Enums\MassIntentionStatus;
use App\Models\MassIntention;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a Mass intention through the parish office: scheduling it for a
 * Mass, marking it offered, or cancelling it.
 *
 * Each step locks the intention and checks it again, so it cannot
 * overwrite a step another clerk has just taken.
 */
class HandleMassIntention
{
    /**
     * Book the intention for a Mass, or move it to another one.
     *
     * @throws ValidationException
     */
    public function schedule(MassIntention $intention, CarbonImmutable $date, int $massId, User $clerk): void
    {
        $mass = BookMassIntention::massOn($date, $massId);

        $this->transition($intention, $clerk, function (MassIntention $intention) use ($date, $mass): void {
            $this->ensure($intention->isRequested() || $intention->isScheduled(), __('This intention is closed.'));

            $intention->mass_date = $date;
            $intention->mass_schedule_id = $mass?->id;
            $intention->status = MassIntentionStatus::Scheduled;
            $intention->scheduled_at ??= now();
        });
    }

    /**
     * Record that the Mass was offered for the intention.
     *
     * @throws ValidationException
     */
    public function markOffered(MassIntention $intention, User $clerk): void
    {
        $this->transition($intention, $clerk, function (MassIntention $intention): void {
            $this->ensure($intention->isScheduled(), __('Schedule the intention for a Mass first.'));
            $this->ensure(! $intention->mass_date->isFuture(), __('The Mass for this intention has not happened yet.'));

            $intention->status = MassIntentionStatus::Offered;
            $intention->offered_at = now();
        });
    }

    /**
     * Cancel the intention, saying why.
     *
     * @throws ValidationException
     */
    public function cancel(MassIntention $intention, string $reason, User $clerk): void
    {
        $this->transition($intention, $clerk, function (MassIntention $intention) use ($reason): void {
            $this->ensure($intention->isRequested() || $intention->isScheduled(), __('This intention is closed.'));

            $intention->status = MassIntentionStatus::Cancelled;
            $intention->cancelled_at = now();
            $intention->cancel_reason = $reason;
        });
    }

    /**
     * Lock the intention, apply the step to the locked copy and save it.
     *
     * @param  Closure(MassIntention): void  $step
     */
    private function transition(MassIntention $intention, User $clerk, Closure $step): void
    {
        DB::transaction(function () use ($intention, $clerk, $step): void {
            $locked = MassIntention::query()->lockForUpdate()->findOrFail($intention->id);

            $step($locked);

            $locked->handled_by = $clerk->id;
            $locked->save();
        });
    }

    /**
     * Refuse the step when the intention is not ready for it.
     *
     * @throws ValidationException
     */
    private function ensure(bool $ready, string $message): void
    {
        if (! $ready) {
            throw ValidationException::withMessages(['intention' => $message]);
        }
    }
}
