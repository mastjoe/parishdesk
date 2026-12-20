<?php

namespace App\Models;

use App\Enums\CertificateRequestStatus;
use App\Enums\SacramentType;
use Carbon\CarbonImmutable;
use Database\Factories\CertificateRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A certificate a member asked the parish for from the portal, for
 * themselves or one of their children.
 *
 * The request names a register entry, or describes one the office has to
 * find in the paper registers and record before it can issue the
 * certificate.
 *
 * @property int $id
 * @property string $request_no
 * @property int $member_id
 * @property int|null $requested_by
 * @property SacramentType $sacrament_type
 * @property int|null $sacrament_record_id
 * @property array{name?: string, received_around?: string, father_name?: string, mother_name?: string}|null $particulars
 * @property string|null $purpose
 * @property string|null $note
 * @property CertificateRequestStatus $status
 * @property int|null $handled_by
 * @property CarbonImmutable|null $ready_at
 * @property CarbonImmutable|null $collected_at
 * @property CarbonImmutable|null $declined_at
 * @property string|null $decline_reason
 * @property CarbonImmutable|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member $member
 * @property-read User|null $requester
 * @property-read SacramentRecord|null $record
 * @property-read User|null $handler
 */
#[Fillable([
    'member_id', 'requested_by', 'sacrament_type', 'sacrament_record_id', 'particulars', 'purpose', 'note',
    'status', 'handled_by', 'ready_at', 'collected_at', 'declined_at', 'decline_reason', 'cancelled_at',
])]
class CertificateRequest extends Model
{
    /** @use HasFactory<CertificateRequestFactory> */
    use HasFactory, LogsActivity;

    /**
     * The key of the numbering sequence for request numbers.
     */
    public const string NUMBER_SEQUENCE = 'certificate_request';

    /**
     * The default format of request numbers.
     */
    public const string NUMBER_FORMAT = 'CRT/{Y}/{seq:3}';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sacrament_type' => SacramentType::class,
            'particulars' => 'array',
            'status' => CertificateRequestStatus::class,
            'ready_at' => 'datetime',
            'collected_at' => 'datetime',
            'declined_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Get the member the certificate is for.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Get the account that sent the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Get the register entry the certificate is issued from.
     *
     * @return BelongsTo<SacramentRecord, $this>
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(SacramentRecord::class, 'sacrament_record_id');
    }

    /**
     * Get the staff user who last moved the request along.
     *
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Limit the query to requests the office still has something to do for.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', CertificateRequestStatus::open());
    }

    /**
     * Whether the request is waiting for the office.
     */
    public function isPending(): bool
    {
        return $this->status === CertificateRequestStatus::Pending;
    }

    /**
     * Whether the certificate is waiting to be collected.
     */
    public function isReady(): bool
    {
        return $this->status === CertificateRequestStatus::Ready;
    }

    /**
     * Configure which attributes are written to the audit log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'sacrament_record_id', 'decline_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('sacraments');
    }
}
