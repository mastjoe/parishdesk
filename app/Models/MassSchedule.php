<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\MassScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A Mass the parish celebrates every week, e.g. Sunday at 7:00 in English.
 *
 * @property int $id
 * @property int $day_of_week 0 for Sunday to 6 for Saturday
 * @property string $time "HH:MM" in the parish time zone
 * @property string|null $language
 * @property string|null $location
 * @property string|null $notes
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['day_of_week', 'time', 'language', 'location', 'notes', 'is_active'])]
class MassSchedule extends Model
{
    /** @use HasFactory<MassScheduleFactory> */
    use HasFactory, LogsActivity;

    /**
     * The days of the week, in the order the schedule lists them.
     *
     * @var array<int, string>
     */
    public const array DAYS = [
        CarbonInterface::SUNDAY => 'Sunday',
        CarbonInterface::MONDAY => 'Monday',
        CarbonInterface::TUESDAY => 'Tuesday',
        CarbonInterface::WEDNESDAY => 'Wednesday',
        CarbonInterface::THURSDAY => 'Thursday',
        CarbonInterface::FRIDAY => 'Friday',
        CarbonInterface::SATURDAY => 'Saturday',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the intentions booked for this Mass.
     *
     * @return HasMany<MassIntention, $this>
     */
    public function intentions(): HasMany
    {
        return $this->hasMany(MassIntention::class);
    }

    /**
     * Limit the query to the Masses still celebrated.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Sort the query by day of the week, then time.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInWeekOrder(Builder $query): void
    {
        $query->orderBy('day_of_week')->orderBy('time');
    }

    /**
     * Whether this Mass is celebrated on the given date.
     */
    public function fallsOn(CarbonImmutable $date): bool
    {
        return $date->dayOfWeek === $this->day_of_week;
    }

    /**
     * Get the name of the day, e.g. "Sunday".
     */
    public function dayName(): string
    {
        return self::DAYS[$this->day_of_week];
    }

    /**
     * Describe the Mass, e.g. "Sunday 7:00, English".
     */
    public function label(): string
    {
        return collect(["{$this->dayName()} {$this->time}", $this->language])->filter()->implode(', ');
    }

    /**
     * Configure which attributes are written to the audit log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('masses');
    }
}
