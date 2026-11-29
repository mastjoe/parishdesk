<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Masses\BookMassIntention;
use App\Actions\Masses\ListMassIntentions;
use App\Actions\Masses\ListMassTimes;
use App\Enums\MassIntentionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\BookMassIntentionRequest;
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
     * Show the intentions the member booked and the form to book another.
     */
    public function index(Request $request, ListMassIntentions $intentions, ListMassTimes $massTimes): Response
    {
        return Inertia::render('portal/MassIntentions', [
            'intentions' => $intentions->bookedBy($request->user())->map(fn (MassIntention $intention): array => MassPresenter::intention($intention)),
            'masses' => $massTimes->celebrated()->map(fn (MassSchedule $mass): array => MassPresenter::schedule($mass)),
            'types' => MassIntentionType::options(),
            'today' => ParishSetting::today()->toDateString(),
            'currency' => ParishSetting::current()->currency,
        ]);
    }

    /**
     * Ask the parish office for a Mass to be offered for an intention.
     */
    public function store(BookMassIntentionRequest $request, BookMassIntention $book): RedirectResponse
    {
        $intention = $book->handle($request->user(), $request->intention(), $request->user()->member);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intention :number sent. The parish office will confirm the Mass.', ['number' => $intention->intention_no])]);

        return to_route('portal.intentions.index');
    }

    /**
     * Withdraw an intention the office has not scheduled yet.
     */
    public function destroy(MassIntention $intention, BookMassIntention $book): RedirectResponse
    {
        Gate::authorize('cancel', $intention);

        $book->withdraw($intention);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intention :number withdrawn.', ['number' => $intention->intention_no])]);

        return back();
    }
}
