<?php

namespace App\Models;

use App\Casts\AsMoney;
use App\Enums\MassIntentionStatus;
use App\Enums\MassIntentionType;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Database\Factories\MassIntentionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A Mass offered for someone's intention, booked by a member from the
 * portal or by the office. The stipend is recorded as an amount until the
 * finance module takes payments.
 *
 * @property int $id
 * @property string $intention_no
 * @property int|null $member_id
 * @property int|null $requested_by
 * @property string $requester_name
 * @property MassIntentionType $type
 * @property string $intention
 * @property CarbonImmutable $mass_date
 * @property int|null $mass_schedule_id
 * @property Money|null $stipend
 * @property string|null $currency
 * @property MassIntentionStatus $status
 * @property int|null $handled_by
 * @property CarbonImmutable|null $scheduled_at
 * @property CarbonImmutable|null $offered_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancel_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member|null $member
 * @property-read User|null $requester
 * @property-read MassSchedule|null $mass
 * @property-read User|null $handler
 */
#[Fillable([
    'member_id', 'requested_by', 'requester_name', 'type', 'intention', 'mass_date', 'mass_schedule_id',
    'stipend', 'status', 'handled_by', 'scheduled_at', 'offered_at', 'cancelled_at', 'cancel_reason',
])]
class MassIntention extends Model
{
    /** @use HasFactory<MassIntentionFactory> */
    use HasFactory, LogsActivity;

    /**
     * The key of the numbering sequence for intention numbers.
     */
    public const string NUMBER_SEQUENCE = 'mass_intention';

    /**
     * The default format of intention numbers.
     */
    public const string NUMBER_FORMAT = 'MI/{Y}/{seq:4}';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'requested',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MassIntentionType::class,
            'mass_date' => 'immutable_date',
            'stipend' => AsMoney::class,
            'status' => MassIntentionStatus::class,
            'scheduled_at' => 'immutable_datetime',
            'offered_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /**
     * Get the member who asked for the Mass, when they are in the register.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Get the portal account that booked the intention.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Get the Mass the intention is offered at.
     *
     * @return BelongsTo<MassSchedule, $this>
     */
    public function mass(): BelongsTo
    {
        return $this->belongsTo(MassSchedule::class, 'mass_schedule_id');
    }

    /**
     * Get the staff user who last moved the intention along.
     *
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Whether the intention still waits for the office to schedule it.
     */
    public function isRequested(): bool
    {
        return $this->status === MassIntentionStatus::Requested;
    }

    /**
     * Whether the intention is booked for a Mass that has not been offered yet.
     */
    public function isScheduled(): bool
    {
        return $this->status === MassIntentionStatus::Scheduled;
    }

    /**
     * Configure which attributes are written to the audit log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'intention', 'mass_date', 'mass_schedule_id', 'status', 'cancel_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('masses');
    }
}
