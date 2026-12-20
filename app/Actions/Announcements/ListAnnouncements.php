<?php

namespace App\Actions\Announcements;

use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds announcements for the office and for the members they are meant for.
 */
class ListAnnouncements
{
    /**
     * Get a page of the office's announcements with a status.
     *
     * @return LengthAwarePaginator<int, Announcement>
     */
    public function withStatus(AnnouncementStatus $status, int $perPage): LengthAwarePaginator
    {
        $query = Announcement::query()->with(['society', 'community', 'creator'])->withStatus($status);

        match ($status) {
            AnnouncementStatus::Published => $query->orderByDesc('is_pinned')->orderByDesc('publish_at'),
            AnnouncementStatus::Scheduled => $query->orderBy('publish_at'),
            AnnouncementStatus::Draft => $query->orderByDesc('updated_at'),
            AnnouncementStatus::Expired => $query->orderByDesc('expires_at'),
        };

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Count the announcements with each status.
     *
     * @return array<string, int>
     */
    public function counts(): array
    {
        $counts = [];

        foreach (AnnouncementStatus::cases() as $status) {
            $counts[$status->value] = Announcement::query()->withStatus($status)->count();
        }

        return $counts;
    }

    /**
     * Get a page of what a member can read, pinned ones first.
     *
     * @return LengthAwarePaginator<int, Announcement>
     */
    public function pageFor(Member $member, User $reader, int $perPage): LengthAwarePaginator
    {
        return $this->readable($member, $reader)
            ->orderByDesc('is_pinned')
            ->orderByDesc('publish_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get the announcements a member's home page leads with: pinned ones,
     * then urgent ones, then the newest.
     *
     * @return Collection<int, Announcement>
     */
    public function topFor(Member $member, User $reader, int $limit): Collection
    {
        return $this->readable($member, $reader)
            ->orderByDesc('is_pinned')
            ->orderByRaw('case when priority = ? then 0 else 1 end', [AnnouncementPriority::Urgent->value])
            ->orderByDesc('publish_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Count what a member can read but has not opened.
     */
    public function unreadCount(Member $member, User $reader): int
    {
        return Announcement::query()
            ->visibleTo($member)
            ->whereDoesntHave('readers', fn (Builder $readers) => $readers->whereKey($reader->id))
            ->count();
    }

    /**
     * Start a query for what a member can read, marking what they opened.
     *
     * @return Builder<Announcement>
     */
    private function readable(Member $member, User $reader): Builder
    {
        return Announcement::query()
            ->visibleTo($member)
            ->with(['society', 'community', 'media'])
            ->withExists(['readers as is_read' => fn (Builder $readers) => $readers->whereKey($reader->id)]);
    }
}
