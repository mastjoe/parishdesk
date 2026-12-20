<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\CertificateRequest;
use App\Models\User;

class CertificateRequestPolicy
{
    /**
     * Determine whether the user can see the queue of certificate requests.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SacramentsCertificateRequestsManage);
    }

    /**
     * Determine whether the user can move a request along: link its entry,
     * issue the certificate, record its collection or decline it.
     *
     * Nobody handles a request they sent or one for their own member record.
     */
    public function handle(User $user, CertificateRequest $request): bool
    {
        return $request->status->isOpen()
            && $request->requested_by !== $user->id
            && $request->member->user_id !== $user->id
            && $user->can(Permission::SacramentsCertificateRequestsManage);
    }

    /**
     * Determine whether the user can cancel a request they sent from the
     * portal, while the office has not acted on it yet.
     */
    public function cancel(User $user, CertificateRequest $request): bool
    {
        return $request->isPending() && $request->requested_by === $user->id;
    }
}
