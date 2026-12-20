<?php

namespace App\Actions\Sacraments;

use App\Enums\CertificateRequestStatus;
use App\Models\CertificateRequest;
use App\Models\SacramentRecord;
use App\Models\User;
use App\Notifications\CertificateReady;
use App\Notifications\CertificateRequestDeclined;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a certificate request through the parish office: finding its
 * register entry, issuing the certificate, recording its collection, or
 * declining it. The member is emailed when it is ready or declined.
 *
 * Each step locks the request and checks it again, so it cannot overwrite
 * a step another clerk has just taken.
 */
class HandleCertificateRequest
{
    /**
     * Issue the certificate from this register entry. An entry not yet
     * linked to any member is linked to the member the request is for.
     *
     * @throws ValidationException
     */
    public function link(CertificateRequest $request, SacramentRecord $record, User $clerk): void
    {
        $this->transition($request, $clerk, function (CertificateRequest $request) use ($record): void {
            $this->ensure($request->isPending(), __('The register entry is fixed once the certificate is issued.'));
            $this->ensure($record->type === $request->sacrament_type, __('Choose a :type entry.', ['type' => strtolower($request->sacrament_type->label())]), 'sacrament_record_id');

            $belongsToMember = in_array($request->member_id, [$record->member_id, $record->spouse_member_id], true);
            $this->ensure($belongsToMember || $record->member_id === null, __('That entry is for another member.'), 'sacrament_record_id');

            if ($record->member_id === null) {
                $record->update(['member_id' => $request->member_id]);
            }

            $request->sacrament_record_id = $record->id;
        });
    }

    /**
     * Mark the certificate as issued and ready to collect, and tell the member.
     *
     * @throws ValidationException
     */
    public function markReady(CertificateRequest $request, User $clerk): void
    {
        $ready = $this->transition($request, $clerk, function (CertificateRequest $request): void {
            $this->ensure($request->isPending(), __('This request is no longer waiting.'));
            $this->ensure($request->sacrament_record_id !== null, __('Find the register entry before issuing the certificate.'));

            $request->status = CertificateRequestStatus::Ready;
            $request->ready_at = now();
        });

        $ready->requester?->notify(new CertificateReady($ready));
    }

    /**
     * Record that the certificate was collected from the office.
     *
     * @throws ValidationException
     */
    public function markCollected(CertificateRequest $request, User $clerk): void
    {
        $this->transition($request, $clerk, function (CertificateRequest $request): void {
            $this->ensure($request->isReady(), __('Only a certificate that is ready can be collected.'));

            $request->status = CertificateRequestStatus::Collected;
            $request->collected_at = now();
        });
    }

    /**
     * Close the request without a certificate, and tell the member why.
     *
     * @throws ValidationException
     */
    public function decline(CertificateRequest $request, string $reason, User $clerk): void
    {
        $declined = $this->transition($request, $clerk, function (CertificateRequest $request) use ($reason): void {
            $this->ensure($request->isPending(), __('Only a waiting request can be declined.'));

            $request->status = CertificateRequestStatus::Declined;
            $request->declined_at = now();
            $request->decline_reason = $reason;
        });

        $declined->requester?->notify(new CertificateRequestDeclined($declined));
    }

    /**
     * Lock the request, apply the step to the locked copy and save it.
     *
     * @param  Closure(CertificateRequest): void  $step
     */
    private function transition(CertificateRequest $request, User $clerk, Closure $step): CertificateRequest
    {
        return DB::transaction(function () use ($request, $clerk, $step): CertificateRequest {
            $locked = CertificateRequest::query()->lockForUpdate()->findOrFail($request->id);

            $step($locked);

            $locked->handled_by = $clerk->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Refuse the step when the request is not ready for it.
     *
     * @throws ValidationException
     */
    private function ensure(bool $ready, string $message, string $field = 'request'): void
    {
        if (! $ready) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
