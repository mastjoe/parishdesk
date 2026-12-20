<?php

namespace App\Actions\Announcements;

use App\Enums\AnnouncementStatus;
use App\Enums\MemberStatus;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Emails published announcements to the members who agreed to be contacted.
 */
class EmailAnnouncements
{
    /**
     * Queue the emails of every published announcement that asks for them
     * and was not emailed before.
     *
     * @return int How many announcements were emailed
     */
    public function handle(): int
    {
        return Announcement::query()
            ->withStatus(AnnouncementStatus::Published)
            ->where('email_members', true)
            ->whereNull('emailed_at')
            ->get()
            ->filter(fn (Announcement $announcement): bool => $this->send($announcement))
            ->count();
    }

    /**
     * Queue one announcement's emails, unless another run already did.
     */
    private function send(Announcement $announcement): bool
    {
        return DB::transaction(function () use ($announcement): bool {
            $claimed = Announcement::query()
                ->whereKey($announcement->id)
                ->whereNull('emailed_at')
                ->toBase()
                ->update(['emailed_at' => now()]);

            if ($claimed === 0) {
                return false;
            }

            $this->recipients($announcement)->chunkById(200, function (Collection $users) use ($announcement): void {
                Notification::send($users, new AnnouncementPublished($announcement));
            });

            return true;
        });
    }

    /**
     * Find the audience's verified accounts whose member agreed to be
     * contacted and still belongs to the parish.
     *
     * @return Builder<User>
     */
    private function recipients(Announcement $announcement): Builder
    {
        return $announcement->audienceAccounts()
            ->whereNotNull('email_verified_at')
            ->whereHas('member', fn (Builder $member) => $member
                ->where('communication_consent', true)
                ->whereNotIn('status', [MemberStatus::Deceased, MemberStatus::TransferredOut]));
    }
}
