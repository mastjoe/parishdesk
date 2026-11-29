<?php

namespace App\Http\Controllers\Admin\Events;

use App\Actions\Events\ListEvents;
use App\Actions\Events\SaveEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\SaveEventRequest;
use App\Models\Event;
use App\Support\Events\CalendarMonth;
use App\Support\Events\EventPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Show the calendar as a month grid or as a list of upcoming events.
     */
    public function index(Request $request, ListEvents $events): Response
    {
        Gate::authorize('viewAny', Event::class);

        $view = $request->query('view') === 'list' ? 'list' : 'month';
        $month = CalendarMonth::from($request->string('month')->value());

        return Inertia::render('admin/events/Index', [
            'view' => $view,
            'month' => $month->toArray(),
            'events' => $view === 'month'
                ? $events->inMonth($month)->map(fn (Event $event): array => EventPresenter::row($event))
                : $events->upcomingPage(20)->through(fn (Event $event): array => EventPresenter::row($event)),
            'can' => ['manage' => $request->user()->can('create', Event::class)],
        ]);
    }

    /**
     * Show the form for a new event, optionally on a given day.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Event::class);

        return Inertia::render('admin/events/Create', [
            'date' => CalendarMonth::day($request->string('date')->value()),
            ...EventPresenter::formOptions(),
        ]);
    }

    /**
     * Add the event, or each event of a repeating series.
     */
    public function store(SaveEventRequest $request, SaveEvent $save): RedirectResponse
    {
        $events = $save->create($request->event(), $request->user(), $request->file('cover'), $request->repeat(), $request->repeatUntil());
        $first = $events->first();

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(':title added to the calendar.|:title added to the calendar :count times.', $events->count(), [
            'title' => $first->title,
            'count' => $events->count(),
        ])]);

        return to_route('admin.events.index', ['month' => EventPresenter::month($first)]);
    }

    /**
     * Show the form for changing an event.
     */
    public function edit(Event $event): Response
    {
        Gate::authorize('update', $event);

        return Inertia::render('admin/events/Edit', [
            'event' => EventPresenter::editable($event->load('media')),
            ...EventPresenter::formOptions(),
        ]);
    }

    /**
     * Change one event.
     */
    public function update(SaveEventRequest $request, Event $event, SaveEvent $save): RedirectResponse
    {
        $save->update($event, $request->event(), $request->file('cover'), $request->boolean('remove_cover'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event saved.')]);

        return to_route('admin.events.index', ['month' => EventPresenter::month($event)]);
    }

    /**
     * Remove an event, or it and the later events of its series.
     */
    public function destroy(Request $request, Event $event, SaveEvent $save): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $removed = $save->delete($event, $request->boolean('following'));

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(':title was removed.|:title and the :count later events were removed.', $removed, [
            'title' => $event->title,
            'count' => $removed - 1,
        ])]);

        return to_route('admin.events.index', ['month' => EventPresenter::month($event)]);
    }
}
