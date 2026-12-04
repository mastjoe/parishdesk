<?php

namespace App\Models;

use App\Enums\SocietyCategory;
use Database\Factories\SocietyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A pious society, choir, council, committee or other parish group, with
 * its members and the members who led it over the years.
 *
 * @property int $id
 * @property string $name
 * @property SocietyCategory $category
 * @property string|null $description
 * @property string|null $patron
 * @property string|null $meeting_schedule
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'category', 'description', 'patron', 'meeting_schedule', 'is_active'])]
class Society extends Model
{
    /** @use HasFactory<SocietyFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * The offices a new society starts with. They can be renamed or removed.
     *
     * @var list<string>
     */
    public const array DEFAULT_POSITIONS = ['President', 'Vice President', 'Secretary', 'Financial Secretary', 'Treasurer'];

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
            'category' => SocietyCategory::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the society's offices, in the order they rank.
     *
     * @return HasMany<SocietyPosition, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(SocietyPosition::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get every membership, past and present.
     *
     * @return HasMany<SocietyMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(SocietyMembership::class);
    }

    /**
     * Get every leadership term, past and present.
     *
     * @return HasMany<SocietyLeadershipTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(SocietyLeadershipTerm::class);
    }

    /**
     * Get the terms running today, one for each office that has a holder.
     *
     * @return HasMany<SocietyLeadershipTerm, $this>
     */
    public function currentTerms(): HasMany
    {
        return $this->terms()->current();
    }

    /**
     * Get the memberships of people who have not left.
     *
     * @return HasMany<SocietyMembership, $this>
     */
    public function currentMemberships(): HasMany
    {
        return $this->memberships()->current();
    }

    /**
     * Limit the query to societies the member holds an office in today.
     *
     * @param  Builder<self>  $query
     */
    public function scopeLedBy(Builder $query, Member $member): void
    {
        $query->whereHas('terms', fn (Builder $terms) => $terms->current()->where('member_id', $member->id));
    }

    /**
     * Whether the member holds an office in the society today.
     */
    public function isLedBy(?Member $member): bool
    {
        return $member !== null && $this->currentTerms()->where('member_id', $member->id)->exists();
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
