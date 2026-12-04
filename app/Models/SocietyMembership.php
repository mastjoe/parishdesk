<?php

namespace App\Models;

use Database\Factories\SocietyMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A member's time in a society. Someone who leaves and rejoins gets a new
 * membership, so the old one stays in the history.
 *
 * @property int $id
 * @property int $society_id
 * @property int $member_id
 * @property Carbon|null $joined_on
 * @property Carbon|null $left_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Society $society
 * @property-read Member $member
 */
#[Fillable(['society_id', 'member_id', 'joined_on', 'left_on'])]
class SocietyMembership extends Model
{
    /** @use HasFactory<SocietyMembershipFactory> */
    use HasFactory, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
            'left_on' => 'date',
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
     * Get the member.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Limit the query to people who have not left the society.
     *
     * @param  Builder<self>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('left_on')->orWhere('left_on', '>', today()));
    }

    /**
     * Whether the member still belongs to the society.
     */
    public function isCurrent(): bool
    {
        return $this->left_on === null || $this->left_on->isAfter(today());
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
