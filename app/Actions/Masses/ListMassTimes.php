<?php

namespace App\Actions\Masses;

use App\Models\MassSchedule;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds the weekly Mass times, in week order.
 */
class ListMassTimes
{
    /**
     * Get every weekly Mass, paused ones included.
     *
     * @return Collection<int, MassSchedule>
     */
    public function all(): Collection
    {
        return MassSchedule::query()->inWeekOrder()->get();
    }

    /**
     * Get the Masses still celebrated, for members to see and to book
     * intentions at.
     *
     * @return Collection<int, MassSchedule>
     */
    public function celebrated(): Collection
    {
        return MassSchedule::query()->active()->inWeekOrder()->get();
    }
}
