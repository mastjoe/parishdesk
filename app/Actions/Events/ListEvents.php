<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Support\Events\CalendarMonth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds the events a calendar or a list shows, for staff or for members.
 * Each event comes with its cover image loaded.
 */
class ListEvents
{
    /**
     * Get the events in the whole weeks of a month's grid, in time order.
     *
     * @return Collection<int, Event>
     */
    public function inMonth(CalendarMonth $month, bool $forMembers = false): Collection
    {
        return $this->query($forMembers)
            ->between($month->gridStart()->utc(), $month->gridEnd()->utc())
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Get the next events that have not finished yet.
     *
     * @return Collection<int, Event>
     */
    public function next(int $limit, bool $forMembers = false): Collection
    {
        return $this->query($forMembers)->upcoming()->orderBy('starts_at')->limit($limit)->get();
    }

    /**
     * Get a page of the events that have not finished yet.
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function upcomingPage(int $perPage): LengthAwarePaginator
    {
        return $this->query(false)->upcoming()->orderBy('starts_at')->paginate($perPage)->withQueryString();
    }

    /**
     * Start a query for events with their cover, limited to those members
     * may see when asked.
     *
     * @return Builder<Event>
     */
    private function query(bool $forMembers): Builder
    {
        return Event::query()->with('media')->when($forMembers, fn (Builder $query) => $query->forMembers());
    }
}
