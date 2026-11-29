<?php

namespace App\Models;

use App\Enums\EventVisibility;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Something happening in the parish, on the calendar.
 *
 * Times are stored in UTC and shown in the parish time zone. An all-day
 * event starts at midnight in the parish time zone. Events created as a
 * repeating series share a series id.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $location
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $all_day
 * @property EventVisibility $visibility
 * @property string|null $series_id
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $creator
 */
#[Fillable(['title', 'description', 'location', 'starts_at', 'ends_at', 'all_day', 'visibility', 'series_id', 'created_by'])]
class Event extends Model implements HasMedia
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'all_day' => 'boolean',
            'visibility' => EventVisibility::class,
        ];
    }

    /**
     * Get the staff user who added the event.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Count the events of the same series that start after this one.
     */
    public function laterInSeriesCount(): int
    {
        if ($this->series_id === null) {
            return 0;
        }

        return self::query()->where('series_id', $this->series_id)->where('starts_at', '>', $this->starts_at)->count();
    }

    /**
     * Limit the query to events that overlap the given period.
     *
     * @param  Builder<self>  $query
     */
    public function scopeBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->where('starts_at', '<', $until)
            ->where(fn (Builder $query) => $query
                ->where('starts_at', '>=', $from)
                ->orWhere('ends_at', '>', $from));
    }

    /**
     * Limit the query to events that have not finished yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('starts_at', '>=', now()->startOfDay())
            ->orWhere('ends_at', '>=', now()));
    }

    /**
     * Limit the query to events members may see in the portal.
     *
     * @param  Builder<self>  $query
     */
    public function scopeForMembers(Builder $query): void
    {
        $query->whereIn('visibility', [EventVisibility::Public, EventVisibility::Members]);
    }

    /**
     * Register the cover image collection.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Register the wide card image shown on the calendar.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->performOnCollections('cover')
            ->nonQueued()
            ->fit(Fit::Crop, 960, 540);
    }

    /**
     * Get the URL of the event's cover image.
     */
    public function coverUrl(): ?string
    {
        return $this->getFirstMediaUrl('cover', 'card') ?: null;
    }

    /**
     * Configure which attributes are written to the audit log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'location', 'starts_at', 'ends_at', 'all_day', 'visibility'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('events');
    }
}
