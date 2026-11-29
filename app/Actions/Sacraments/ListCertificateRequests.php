<?php

namespace App\Actions\Sacraments;

use App\Enums\CertificateRequestStatus;
use App\Enums\SacramentType;
use App\Models\CertificateRequest;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds certificate requests for the office queue and for the member who
 * sent them, and the register entries a member can ask a certificate for.
 */
class ListCertificateRequests
{
    /**
     * The tabs of the office queue and the statuses each shows.
     *
     * @var array<string, list<CertificateRequestStatus>>
     */
    public const array TABS = [
        'pending' => [CertificateRequestStatus::Pending],
        'ready' => [CertificateRequestStatus::Ready],
        'closed' => [CertificateRequestStatus::Collected, CertificateRequestStatus::Declined, CertificateRequestStatus::Cancelled],
    ];

    /**
     * Read the tab from a query value, falling back to the waiting requests.
     */
    public static function tab(?string $value): string
    {
        return is_string($value) && array_key_exists($value, self::TABS) ? $value : 'pending';
    }

    /**
     * Get a page of one tab of the office queue. Open requests come oldest
     * first; closed ones latest first.
     *
     * @return LengthAwarePaginator<int, CertificateRequest>
     */
    public function page(string $tab, int $perPage): LengthAwarePaginator
    {
        $tab = self::tab($tab);
        $closed = $tab === 'closed';

        return CertificateRequest::query()
            ->with(['member.media', 'requester', 'record', 'handler'])
            ->whereIn('status', self::TABS[$tab])
            ->orderBy($closed ? 'updated_at' : 'created_at', $closed ? 'desc' : 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Count the requests waiting for the office and those ready to collect.
     *
     * @return array{pending: int, ready: int}
     */
    public function counts(): array
    {
        return [
            'pending' => CertificateRequest::query()->where('status', CertificateRequestStatus::Pending)->count(),
            'ready' => CertificateRequest::query()->where('status', CertificateRequestStatus::Ready)->count(),
        ];
    }

    /**
     * Get the requests a portal account sent, the latest first.
     *
     * @return Collection<int, CertificateRequest>
     */
    public function sentBy(User $user): Collection
    {
        return CertificateRequest::query()
            ->with(['member.media', 'requester', 'record'])
            ->where('requested_by', $user->id)
            ->latest()
            ->get();
    }

    /**
     * Get the member's register entries the parish issues a certificate
     * for, oldest first.
     *
     * @return Collection<int, SacramentRecord>
     */
    public function certifiableEntries(Member $member): Collection
    {
        return SacramentRecord::query()->forMember($member)
            ->whereIn('type', SacramentType::withCertificates())
            ->orderBy('received_on')
            ->get();
    }
}
