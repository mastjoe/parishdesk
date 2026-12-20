<?php

namespace App\Http\Controllers\Admin\Masses;

use App\Actions\Masses\BookMassIntention;
use App\Actions\Masses\HandleMassIntention;
use App\Actions\Masses\ListMassIntentions;
use App\Actions\Masses\ListMassTimes;
use App\Enums\MassIntentionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Masses\CancelMassIntentionRequest;
use App\Http\Requests\Admin\Masses\ScheduleMassIntentionRequest;
use App\Http\Requests\Admin\Masses\StoreMassIntentionRequest;
use App\Models\MassIntention;
use App\Models\MassSchedule;
use App\Models\ParishSetting;
use App\Support\Masses\MassPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MassIntentionController extends Controller
{
    /**
     * List the intentions: those members asked for, those booked from today
     * by date and Mass, or the closed ones.
     */
    public function index(Request $request, ListMassIntentions $intentions, ListMassTimes $massTimes): Response
    {
        Gate::authorize('viewAny', MassIntention::class);

        $tab = ListMassIntentions::tab($request->string('status')->value());
        $user = $request->user();

        return Inertia::render('admin/masses/intentions/Index', [
            'intentions' => $intentions->page($tab, 30)->through(fn (MassIntention $intention): array => [
                ...MassPresenter::intention($intention),
                'canHandle' => $user->can('handle', $intention),
            ]),
            'status' => $tab,
            'counts' => $intentions->counts(),
            'masses' => $massTimes->celebrated()->map(fn (MassSchedule $mass): array => MassPresenter::schedule($mass)),
            'types' => MassIntentionType::options(),
            'today' => ParishSetting::today()->toDateString(),
            'can' => ['create' => $user->can('create', MassIntention::class)],
        ]);
    }

    /**
     * Book an intention at the office. It is scheduled straight away.
     */
    public function store(StoreMassIntentionRequest $request, BookMassIntention $book): RedirectResponse
    {
        $intention = $book->handle($request->user(), $request->intention(), $request->member(), byOffice: true);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intention :number booked.', ['number' => $intention->intention_no])]);

        return back();
    }

    /**
     * Book an intention for a Mass, or move it to another one.
     */
    public function schedule(ScheduleMassIntentionRequest $request, MassIntention $intention, HandleMassIntention $handle): RedirectResponse
    {
        $handle->schedule($intention, $request->massDate(), (int) $request->validated('mass_schedule_id'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intention :number scheduled.', ['number' => $intention->intention_no])]);

        return back();
    }

    /**
     * Record that the Mass was offered for the intention.
     */
    public function offered(Request $request, MassIntention $intention, HandleMassIntention $handle): RedirectResponse
    {
        Gate::authorize('handle', $intention);

        $handle->markOffered($intention, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intention :number marked as offered.', ['number' => $intention->intention_no])]);

        return back();
    }

    /**
     * Cancel the intention.
     */
    public function cancel(CancelMassIntentionRequest $request, MassIntention $intention, HandleMassIntention $handle): RedirectResponse
    {
        $handle->cancel($intention, $request->validated('reason'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intention :number cancelled.', ['number' => $intention->intention_no])]);

        return back();
    }
}
