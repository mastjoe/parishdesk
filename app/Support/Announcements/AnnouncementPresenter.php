<?php

namespace App\Support\Announcements;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\Community;
use App\Models\ParishSetting;
use App\Models\Society;
use Carbon\CarbonImmutable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Shapes announcements for the admin and the portal, with their times in
 * the parish time zone.
 */
class AnnouncementPresenter
{
    /**
     * Describe an announcement for the office. Load `society`, `community`
     * and `creator` first.
     *
     * @return array<string, mixed>
     */
    public static function row(Announcement $announcement): array
    {
        return [
            ...self::common($announcement),
            'status' => $announcement->status()->value,
            'statusLabel' => $announcement->status()->label(),
            'lastDay' => self::lastDay($announcement),
            'emailMembers' => $announcement->email_members,
            'emailedOn' => self::local($announcement->emailed_at)?->toDateString(),
            'author' => $announcement->creator?->name,
        ];
    }

    /**
     * Describe an announcement for a member. Load `society`, `community`
     * and `media` first.
     *
     * @return array<string, mixed>
     */
    public static function forMember(Announcement $announcement): array
    {
        return [
            ...self::common($announcement),
            'isRead' => (bool) $announcement->is_read,
            'attachmentsCount' => $announcement->getMedia('attachments')->count(),
        ];
    }

    /**
     * Describe the announcement's files. Load `media` first.
     *
     * @return list<array{uuid: string, name: string, size: string, isImage: bool}>
     */
    public static function attachments(Announcement $announcement): array
    {
        return array_values($announcement->getMedia('attachments')->map(fn (Media $media): array => [
            'uuid' => (string) $media->uuid,
            'name' => $media->file_name,
            'size' => $media->human_readable_size,
            'isImage' => str_starts_with((string) $media->mime_type, 'image/'),
        ])->all());
    }

    /**
     * Get the form fields of an announcement, in the parish time zone.
     *
     * @return array<string, mixed>
     */
    public static function form(Announcement $announcement): array
    {
        $status = $announcement->status();
        $publishAt = $status === AnnouncementStatus::Scheduled ? self::local($announcement->publish_at) : null;

        return [
            'title' => $announcement->title,
            'body' => $announcement->body,
            'audience' => $announcement->audience->value,
            'society_id' => $announcement->society_id !== null ? (string) $announcement->society_id : null,
            'community_id' => $announcement->community_id !== null ? (string) $announcement->community_id : null,
            'priority' => $announcement->priority->value,
            'is_pinned' => $announcement->is_pinned,
            'email_members' => $announcement->email_members,
            'timing' => match ($status) {
                AnnouncementStatus::Draft => 'draft',
                AnnouncementStatus::Scheduled => 'schedule',
                default => 'now',
            },
            'publish_on' => $publishAt?->toDateString() ?? '',
            'publish_time' => $publishAt?->format('H:i') ?? '',
            'show_until' => self::lastDay($announcement) ?? '',
        ];
    }

    /**
     * Get the choices the announcement form offers. Inactive societies are
     * left out, except the one the announcement is already for.
     *
     * @return array<string, mixed>
     */
    public static function formOptions(?Announcement $announcement = null): array
    {
        $option = fn (Society|Community $group): array => ['value' => (string) $group->id, 'label' => $group->name];

        return [
            'audiences' => AnnouncementAudience::options(),
            'priorities' => AnnouncementPriority::options(),
            'societies' => Society::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $announcement?->society_id))
                ->orderBy('name')->get()->map($option),
            'communities' => Community::query()->orderBy('name')->get()->map($option),
            'maxAttachments' => Announcement::MAX_ATTACHMENTS,
        ];
    }

    /**
     * Describe what the office and members both see.
     *
     * @return array<string, mixed>
     */
    private static function common(Announcement $announcement): array
    {
        $publishAt = self::local($announcement->publish_at);

        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'body' => $announcement->body,
            'audienceLabel' => match ($announcement->audience) {
                AnnouncementAudience::Everyone => $announcement->audience->label(),
                AnnouncementAudience::Society => $announcement->society->name ?? __('Deleted society'),
                AnnouncementAudience::Community => $announcement->community->name ?? __('Deleted community'),
            },
            'priority' => $announcement->priority->value,
            'priorityLabel' => $announcement->priority->label(),
            'isPinned' => $announcement->is_pinned,
            'publishOn' => $publishAt?->toDateString(),
            'publishTime' => $publishAt?->format('H:i'),
        ];
    }

    /**
     * Get the last day the announcement is shown. It expires at midnight
     * after that day.
     */
    private static function lastDay(Announcement $announcement): ?string
    {
        return self::local($announcement->expires_at)?->subSecond()->toDateString();
    }

    /**
     * Move a moment into the parish time zone.
     */
    private static function local(?CarbonImmutable $moment): ?CarbonImmutable
    {
        return $moment?->setTimezone(ParishSetting::current()->timezone);
    }
}
