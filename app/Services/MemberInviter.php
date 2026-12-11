<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adds a person to a factory. New people receive a password-set link
 * (no plaintext passwords are generated, shown or emailed).
 */
class MemberInviter
{
    /**
     * @param  array<int, int>  $roleIds
     */
    public function invite(Tenant $tenant, string $email, string $name, array $roleIds, ?string $jobTitle, User $invitedBy): Membership
    {
        $email = Str::lower(trim($email));

        [$membership, $isNewUser] = DB::transaction(function () use ($tenant, $email, $name, $roleIds, $jobTitle, $invitedBy) {
            // Licence seat limit is enforced on the server.
            if ($tenant->userLimitReached()) {
                throw ValidationException::withMessages(['email' => __('The licensed user limit (:max) for this factory has been reached.', ['max' => $tenant->max_users])]);
            }

            $user = User::query()->where('email', $email)->first();
            $isNewUser = false;

            if (! $user) {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::password(40),
                    'locale' => app()->getLocale(),
                ]);
                $isNewUser = true;
            } elseif ($user->memberships()->where('tenant_id', $tenant->id)->exists()) {
                throw ValidationException::withMessages(['email' => __('This person is already a member of this factory.')]);
            }

            $membership = Membership::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'status' => Membership::STATUS_ACTIVE,
                'job_title' => $jobTitle,
                'invited_by' => $invitedBy->id,
                'joined_at' => now(),
            ]);
            $membership->syncRoles($roleIds);

            return [$membership, $isNewUser];
        });

        if ($isNewUser) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        return $membership;
    }
}
