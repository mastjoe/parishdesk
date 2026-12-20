<?php

namespace App\Actions\Access;

use App\Models\User;
use Illuminate\Support\Facades\Password;

/**
 * Looks after a user's account: their details, whether they can sign in,
 * and resetting their password.
 */
class ManageUserAccount
{
    /**
     * Change the user's name and email. A new email has to be verified again.
     *
     * @param  array{name?: string, email?: string}  $data
     */
    public function updateDetails(User $user, array $data): void
    {
        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
    }

    /**
     * Let a deactivated user sign in again, or stop an active one from signing in.
     */
    public function toggleActive(User $user): void
    {
        $user->update(['is_active' => ! $user->is_active]);
    }

    /**
     * Email the user a password reset link and note it in the audit log.
     */
    public function sendPasswordReset(User $user): void
    {
        Password::broker()->sendResetLink(['email' => $user->email]);

        activity('access')->performedOn($user)->event('password_reset_sent')->log("Sent a password reset link to {$user->email}");
    }
}
