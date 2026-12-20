<?php

namespace App\Http\Controllers\Admin\Masses;

use App\Actions\Masses\ListMassTimes;
use App\Actions\Masses\SaveMassSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Masses\SaveMassScheduleRequest;
use App\Models\MassSchedule;
use App\Support\Masses\MassPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MassScheduleController extends Controller
{
    /**
     * List the weekly Masses, in week order.
     */
    public function index(ListMassTimes $massTimes): Response
    {
        Gate::authorize('manage', MassSchedule::class);

        return Inertia::render('admin/masses/Schedule', [
            'masses' => $massTimes->all()->map(fn (MassSchedule $mass): array => MassPresenter::schedule($mass)),
            'days' => MassPresenter::days(),
        ]);
    }

    /**
     * Add a weekly Mass.
     */
    public function store(SaveMassScheduleRequest $request, SaveMassSchedule $schedule): RedirectResponse
    {
        $mass = $schedule->handle($request->mass());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':mass added to the Mass times.', ['mass' => $mass->label()])]);

        return back();
    }

    /**
     * Change a weekly Mass.
     */
    public function update(SaveMassScheduleRequest $request, MassSchedule $mass, SaveMassSchedule $schedule): RedirectResponse
    {
        $schedule->handle($request->mass(), $mass);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mass time saved.')]);

        return back();
    }

    /**
     * Remove a weekly Mass.
     */
    public function destroy(MassSchedule $mass, SaveMassSchedule $schedule): RedirectResponse
    {
        Gate::authorize('manage', MassSchedule::class);

        $schedule->delete($mass);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':mass was removed from the Mass times.', ['mass' => $mass->label()])]);

        return back();
    }
}
