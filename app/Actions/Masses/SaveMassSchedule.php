<?php

namespace App\Actions\Masses;

use App\Models\MassSchedule;

/**
 * Adds a weekly Mass, changes one, or removes it.
 */
class SaveMassSchedule
{
    /**
     * Add a weekly Mass, or change one.
     *
     * @param  array{day_of_week: int, time: string, language: string|null, location: string|null, notes: string|null, is_active: bool}  $data
     */
    public function handle(array $data, ?MassSchedule $mass = null): MassSchedule
    {
        $mass ??= new MassSchedule;
        $mass->fill($data)->save();

        return $mass;
    }

    /**
     * Remove a weekly Mass. Intentions already booked for it keep their date
     * and lose only the link to the Mass.
     */
    public function delete(MassSchedule $mass): void
    {
        $mass->delete();
    }
}
