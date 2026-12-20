<?php

namespace App\Actions\Announcements;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps who has opened an announcement in the portal.
 */
class TrackAnnouncementReads
{
    /**
     * Note that the user opened the announcement. Only the first time counts.
     */
    public function record(Announcement $announcement, User $reader): void
    {
        DB::table('announcement_reads')->insertOrIgnore([
            'announcement_id' => $announcement->id,
            'user_id' => $reader->id,
            'read_at' => now(),
        ]);
    }

    /**
     * Count the portal accounts in the audience and how many of them have
     * opened the announcement.
     *
     * @return array{seen: int, total: int}
     */
    public function summary(Announcement $announcement): array
    {
        return [
            'seen' => $announcement->audienceAccounts()
                ->whereIn('id', DB::table('announcement_reads')->where('announcement_id', $announcement->id)->select('user_id'))
                ->count(),
            'total' => $announcement->audienceAccounts()->count(),
        ];
    }
}
