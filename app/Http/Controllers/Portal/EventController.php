<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Events\ListEvents;
use App\Actions\Masses\ListMassTimes;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\MassSchedule;
use App\Support\Events\CalendarMonth;
use App\Support\Events\EventPresenter;
use App\Support\Masses\MassPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * How many of the next events the page lists above the calendar.
     */
    private const int UPCOMING_LIMIT = 6;

    /**
     * Show the parish calendar for a month, the next events, and the
     * weekly Mass times.
     */
    public function __invoke(Request $request, ListEvents $events, ListMassTimes $massTimes): Response
    {
        $month = CalendarMonth::from($request->string('month')->value());

        return Inertia::render('portal/Events', [
            'month' => $month->toArray(),
            'events' => $events->inMonth($month, forMembers: true)->map(fn (Event $event): array => EventPresenter::row($event)),
            'upcoming' => $events->next(self::UPCOMING_LIMIT, forMembers: true)->map(fn (Event $event): array => EventPresenter::row($event)),
            'masses' => $massTimes->celebrated()->map(fn (MassSchedule $mass): array => MassPresenter::schedule($mass)),
        ]);
    }
}
