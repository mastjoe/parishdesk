<?php

namespace App\Actions\Announcements;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Models\Announcement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Writes announcements and changes them, with their attachments.
 *
 * @phpstan-type AnnouncementData array{title: string, body: string, audience: AnnouncementAudience, society_id: int|null, community_id: int|null, priority: AnnouncementPriority, is_pinned: bool, publish_at: CarbonImmutable|null, expires_at: CarbonImmutable|null, email_members: bool}
 */
class SaveAnnouncement
{
    /**
     * Write an announcement.
     *
     * @param  AnnouncementData  $data
     * @param  array<int, UploadedFile>  $attachments
     */
    public function create(array $data, User $creator, array $attachments = []): Announcement
    {
        return DB::transaction(function () use ($data, $creator, $attachments): Announcement {
            $announcement = Announcement::query()->create([...$data, 'created_by' => $creator->id]);

            $this->attach($announcement, $attachments);

            return $announcement;
        });
    }

    /**
     * Change an announcement, adding and removing attachments.
     *
     * @param  AnnouncementData  $data
     * @param  array<int, UploadedFile>  $attachments
     * @param  array<int, string>  $removedAttachments  The uuids of the attachments to remove
     */
    public function update(Announcement $announcement, array $data, array $attachments = [], array $removedAttachments = []): Announcement
    {
        return DB::transaction(function () use ($announcement, $data, $attachments, $removedAttachments): Announcement {
            $announcement->update($data);

            foreach ($removedAttachments as $uuid) {
                $announcement->attachment($uuid)?->delete();
            }

            $this->attach($announcement, $attachments);

            return $announcement;
        });
    }

    /**
     * Store the uploaded files with the announcement.
     *
     * @param  array<int, UploadedFile>  $attachments
     */
    private function attach(Announcement $announcement, array $attachments): void
    {
        foreach ($attachments as $file) {
            $announcement->addMedia($file)->toMediaCollection('attachments');
        }
    }
}
