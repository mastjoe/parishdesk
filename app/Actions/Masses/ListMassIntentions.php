<?php

namespace App\Actions\Masses;

use App\Enums\MassIntentionStatus;
use App\Models\MassIntention;
use App\Models\ParishSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds Mass intentions for the office queue and for the member who booked
 * them. Each intention comes with its Mass loaded.
 */
class ListMassIntentions
{
    /**
     * The tabs of the office queue.
     */
    public const array TABS = ['requested', 'scheduled', 'closed'];

    /**
     * Read the tab from a query value, falling back to the upcoming ones.
     */
    public static function tab(?string $value): string
    {
        return in_array($value, self::TABS, true) ? $value : 'scheduled';
    }

    /**
     * Get a page of one tab of the office queue: those members asked for,
     * oldest first; those booked from today, by date; or the closed ones,
     * which include scheduled intentions whose Mass has passed, latest first.
     *
     * @return LengthAwarePaginator<int, MassIntention>
     */
    public function page(string $tab, int $perPage): LengthAwarePaginator
    {
        $query = MassIntention::query()->with(['mass', 'handler']);

        match (self::tab($tab)) {
            'requested' => $query->where('status', MassIntentionStatus::Requested)->orderBy('mass_date')->orderBy('created_at'),
            'scheduled' => $this->upcoming($query)->orderBy('mass_date'),
            default => $query->where(fn (Builder $query) => $query
                ->whereIn('status', [MassIntentionStatus::Offered, MassIntentionStatus::Cancelled])
                ->orWhere(fn (Builder $query) => $query->where('status', MassIntentionStatus::Scheduled)->where('mass_date', '<', $this->today())))
                ->orderByDesc('mass_date'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Count the intentions waiting to be scheduled and those booked from today.
     *
     * @return array{requested: int, scheduled: int}
     */
    public function counts(): array
    {
        return [
            'requested' => MassIntention::query()->where('status', MassIntentionStatus::Requested)->count(),
            'scheduled' => $this->upcoming(MassIntention::query())->count(),
        ];
    }

    /**
     * Get the intentions a portal account booked, the latest first.
     *
     * @return Collection<int, MassIntention>
     */
    public function bookedBy(User $user): Collection
    {
        return MassIntention::query()->with('mass')->where('requested_by', $user->id)->latest()->get();
    }

    /**
     * Limit the query to intentions booked for a Mass from today on.
     *
     * @param  Builder<MassIntention>  $query
     * @return Builder<MassIntention>
     */
    private function upcoming(Builder $query): Builder
    {
        return $query->where('status', MassIntentionStatus::Scheduled)->where('mass_date', '>=', $this->today());
    }

    /**
     * Get today's date in the parish time zone.
     */
    private function today(): string
    {
        return ParishSetting::today()->toDateString();
    }
}
