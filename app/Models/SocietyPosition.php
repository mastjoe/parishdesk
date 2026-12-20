<?php

namespace App\Models;

use Database\Factories\SocietyPositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * An office in a society, such as President or Secretary.
 *
 * @property int $id
 * @property int $society_id
 * @property string $title
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Society $society
 */
#[Fillable(['society_id', 'title', 'sort_order'])]
class SocietyPosition extends Model
{
    /** @use HasFactory<SocietyPositionFactory> */
    use HasFactory, LogsActivity;

    /**
     * Get the society the office belongs to.
     *
     * @return BelongsTo<Society, $this>
     */
    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }

    /**
     * Get everyone who held the office, the latest first.
     *
     * @return HasMany<SocietyLeadershipTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(SocietyLeadershipTerm::class)->orderByDesc('started_on')->orderByDesc('id');
    }

    /**
     * Configure which attributes are written to the audit log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['society_id', 'title'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('societies');
    }
}
