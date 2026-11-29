<?php

namespace App\Actions\Sacraments;

use App\Enums\CertificateRequestStatus;
use App\Enums\SacramentType;
use App\Models\CertificateRequest;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Models\User;
use App\Support\Numbering\NumberGenerator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Asks the parish office for a certificate, for a member or one of their
 * children, or cancels the request before the office acts on it.
 */
class RequestCertificate
{
    public function __construct(
        private NumberGenerator $numbers,
    ) {}

    /**
     * Get the members a member may ask for certificates for: themselves and,
     * as a father or mother, the children of their family.
     *
     * @return Collection<int, Member>
     */
    public function eligibleMembers(Member $requester): Collection
    {
        return (new Collection([$requester]))->merge($requester->familyChildren());
    }

    /**
     * Record the request with its own number.
     *
     * Either a register entry of the member is named, or the sacrament is
     * described for the office to find in the paper registers.
     *
     * @param  array{sacrament_record_id?: int|null, sacrament_type?: string|null, particulars?: array{name?: string, received_around?: string, father_name?: string, mother_name?: string}|null, purpose?: string|null, note?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function handle(User $requester, Member $member, array $data): CertificateRequest
    {
        $record = $this->record($member, $data['sacrament_record_id'] ?? null);
        $type = $record !== null ? $record->type : SacramentType::tryFrom((string) ($data['sacrament_type'] ?? ''));

        if ($type?->certificateTitle() === null) {
            throw ValidationException::withMessages(['sacrament_type' => __('The parish does not issue a certificate for that sacrament.')]);
        }

        return DB::transaction(function () use ($requester, $member, $data, $record, $type): CertificateRequest {
            $alreadyAsked = $member->certificateRequests()->open()->where('sacrament_type', $type)->lockForUpdate()->exists();

            if ($alreadyAsked) {
                throw ValidationException::withMessages(['sacrament_type' => __('A request for this certificate is already with the parish office.')]);
            }

            $request = new CertificateRequest([
                'member_id' => $member->id,
                'requested_by' => $requester->id,
                'sacrament_type' => $type,
                'sacrament_record_id' => $record?->id,
                'particulars' => $record === null ? (array_filter($data['particulars'] ?? []) ?: null) : null,
                'purpose' => $data['purpose'] ?? null,
                'note' => $data['note'] ?? null,
            ]);
            $request->request_no = $this->numbers->next(CertificateRequest::NUMBER_SEQUENCE, CertificateRequest::NUMBER_FORMAT, resetsYearly: true);
            $request->save();

            return $request;
        });
    }

    /**
     * Cancel a request the office has not acted on yet.
     *
     * @throws ValidationException
     */
    public function cancel(CertificateRequest $request): void
    {
        DB::transaction(function () use ($request): void {
            $locked = CertificateRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! $locked->isPending()) {
                throw ValidationException::withMessages(['request' => __('The parish office has already acted on this request.')]);
            }

            $locked->update(['status' => CertificateRequestStatus::Cancelled, 'cancelled_at' => now()]);
        });
    }

    /**
     * Find the named register entry, which must be the member's own.
     *
     * @throws ValidationException
     */
    private function record(Member $member, ?int $recordId): ?SacramentRecord
    {
        if ($recordId === null) {
            return null;
        }

        return SacramentRecord::query()->forMember($member)->find($recordId)
            ?? throw ValidationException::withMessages(['sacrament_record_id' => __('That entry is not in the register for :name.', ['name' => $member->full_name])]);
    }
}
