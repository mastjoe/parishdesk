<?php

namespace App\Models;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * News from the parish office to all members, a society or a community.
 *
 * Times are stored in UTC. An announcement without a publish time is a
 * draft, and it goes live and expires by the clock alone, so no scheduled
 * job is needed to show or hide it.
 *
 * @property int $id
 * @property string $title
 * @property string $body
 * @property AnnouncementAudience $audience
 * @property int|null $society_id
 * @property int|null $community_id
 * @property AnnouncementPriority $priority
 * @property bool $is_pinned
 * @property CarbonImmutable|null $publish_at
 * @property CarbonImmutable|null $expires_at
 * @property bool $email_members
 * @property CarbonImmutable|null $emailed_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Society|null $society
 * @property-read Community|null $community
 * @property-read User|null $creator
 * @property-read bool|null $is_read Loaded by ListAnnouncements for a reader
 */
#[Fillable(['title', 'body', 'audience', 'society_id', 'community_id', 'priority', 'is_pinned', 'publish_at', 'expires_at', 'email_members', 'created_by'])]
class Announcement extends Model implements HasMedia
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    /**
     * How many files an announcement can carry.
     */
    public const int MAX_ATTACHMENTS = 5;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'audience' => 'everyone',
        'priority' => 'normal',
        'is_pinned' => false,
        'email_members' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => AnnouncementAudience::class,
            'priority' => AnnouncementPriority::class,
            'is_pinned' => 'boolean',
            'publish_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'email_members' => 'boolean',
            'emailed_at' => 'immutable_datetime',
            'is_read' => 'boolean',
        ];
    }

    /**
     * Get the society the announcement is for. A deleted society is not found.
     *
     * @return BelongsTo<Society, $this>
     */
    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }

    /**
     * Get the community the announcement is for.
     *
     * @return BelongsTo<Community, $this>
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    /**
     * Get the staff user who wrote the announcement.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the accounts that have opened the announcement in the portal.
     *
     * @return BelongsToMany<User, $this>
     */
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_reads')->withPivot('read_at');
    }

    /**
     * Work out where the announcement stands now.
     */
    public function status(): AnnouncementStatus
    {
        return match (true) {
            $this->publish_at === null => AnnouncementStatus::Draft,
            $this->publish_at->isFuture() => AnnouncementStatus::Scheduled,
            $this->expires_at !== null && ! $this->expires_at->isFuture() => AnnouncementStatus::Expired,
            default => AnnouncementStatus::Published,
        };
    }

    /**
     * Limit the query to announcements with a status, the way status()
     * works it out.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithStatus(Builder $query, AnnouncementStatus $status): void
    {
        match ($status) {
            AnnouncementStatus::Draft => $query->whereNull('publish_at'),
            AnnouncementStatus::Scheduled => $query->where('publish_at', '>', now()),
            AnnouncementStatus::Expired => $query->where('publish_at', '<=', now())->where('expires_at', '<=', now()),
            AnnouncementStatus::Published => $query->where('publish_at', '<=', now())
                ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now())),
        };
    }

    /**
     * Limit the query to published announcements the member is in the
     * audience of. audienceMembers() answers the same question the other
     * way round, so change them together.
     *
     * An announcement whose society or community was deleted is for nobody.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, Member $member): void
    {
        $query->withStatus(AnnouncementStatus::Published)->where(fn (Builder $query) => $query
            ->where('audience', AnnouncementAudience::Everyone)
            ->orWhere(fn (Builder $query) => $query
                ->where('audience', AnnouncementAudience::Society)
                ->whereHas('society', fn (Builder $society) => $society
                    ->whereHas('memberships', fn (Builder $memberships) => $memberships->current()->where('member_id', $member->id))))
            ->when($member->community_id !== null, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                ->where('audience', AnnouncementAudience::Community)
                ->where('community_id', $member->community_id))));
    }

    /**
     * Whether the member may read the announcement in the portal now.
     */
    public function isVisibleTo(Member $member): bool
    {
        return self::query()->whereKey($this->id)->visibleTo($member)->exists();
    }

    /**
     * Find the members the announcement is for, whether or not they have a
     * portal account.
     *
     * @return Builder<Member>
     */
    public function audienceMembers(): Builder
    {
        return match ($this->audience) {
            AnnouncementAudience::Everyone => Member::query(),
            AnnouncementAudience::Society => Member::query()->whereHas('societyMemberships', fn (Builder $memberships) => $memberships
                ->current()
                ->whereIn('society_id', Society::query()->whereKey($this->society_id)->select('id'))),
            AnnouncementAudience::Community => Member::query()->whereNotNull('community_id')->where('community_id', $this->community_id),
        };
    }

    /**
     * Find the active portal accounts of the members the announcement is for.
     *
     * @return Builder<User>
     */
    public function audienceAccounts(): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->whereIn('id', $this->audienceMembers()->whereNotNull('user_id')->select('user_id'));
    }

    /**
     * Keep attachments on a private disk. They are only served through
     * routes that check who is asking.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')
            ->useDisk('attachments')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Find one of the announcement's own attachments.
     */
    public function attachment(string $uuid): ?Media
    {
        return $this->getMedia('attachments')->firstWhere('uuid', $uuid);
    }

    /**
     * Configure which attributes are written to the audit log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'audience', 'society_id', 'community_id', 'priority', 'is_pinned', 'publish_at', 'expires_at', 'email_members'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('announcements');
    }
}
