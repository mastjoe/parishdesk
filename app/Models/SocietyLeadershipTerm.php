<?php

namespace App\Models;

use Database\Factories\SocietyLeadershipTermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A period during which a member held an office in a society. Together the
 * terms are the society's leadership history.
 *
 * @property int $id
 * @property int $society_id
 * @property int $society_position_id
 * @property int $member_id
 * @property Carbon $started_on
 * @property Carbon|null $ended_on
 * @property Carbon|null $elected_on
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Society $society
 * @property-read SocietyPosition $position
 * @property-read Member $member
 */
#[Fillable(['society_id', 'society_position_id', 'member_id', 'started_on', 'ended_on', 'elected_on', 'notes'])]
class SocietyLeadershipTerm extends Model
{
    /** @use HasFactory<SocietyLeadershipTermFactory> */
    use HasFactory, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
            'elected_on' => 'date',
        ];
    }

    /**
     * Get the society.
     *
     * @return BelongsTo<Society, $this>
     */
    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class)->withTrashed();
    }

    /**
     * Get the office held.
     *
     * @return BelongsTo<SocietyPosition, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(SocietyPosition::class, 'society_position_id');
    }

    /**
     * Get the member who held the office.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Limit the query to terms running today.
     *
     * @param  Builder<self>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('started_on', '<=', today())
            ->where(fn (Builder $query) => $query->whereNull('ended_on')->orWhere('ended_on', '>=', today()));
    }

    /**
     * Whether the term is running today.
     */
    public function isCurrent(): bool
    {
        return $this->started_on->lte(today()) && ($this->ended_on === null || $this->ended_on->gte(today()));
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
            ->useLogName('societies');
    }
}
