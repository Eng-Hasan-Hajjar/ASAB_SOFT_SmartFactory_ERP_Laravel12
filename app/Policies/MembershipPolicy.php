<?php

namespace App\Policies;

use App\Models\Membership;
use App\Models\User;
use App\Tenancy\TenantContext;

class MembershipPolicy
{
    public function __construct(protected TenantContext $context) {}

    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, Membership $member): bool
    {
        return $this->sameTenant($member) && $user->can('members.view');
    }

    public function create(User $user): bool
    {
        return $user->can('members.invite');
    }

    public function update(User $user, Membership $member): bool
    {
        return $this->sameTenant($member)
            && $user->can('members.update')
            && $this->mayManage($user, $member);
    }

    public function suspend(User $user, Membership $member): bool
    {
        return $this->sameTenant($member)
            && $user->can('members.suspend')
            && $member->user_id !== $user->id
            && $this->mayManage($user, $member);
    }

    public function delete(User $user, Membership $member): bool
    {
        return $this->sameTenant($member)
            && $user->can('members.remove')
            && $member->user_id !== $user->id
            && ! $member->is_owner;
    }

    /** Only owners may manage other owners. */
    protected function mayManage(User $user, Membership $member): bool
    {
        return ! $member->is_owner || (bool) $this->context->membershipFor($user)?->is_owner;
    }

    protected function sameTenant(Membership $member): bool
    {
        return $this->context->id() !== null && (int) $member->tenant_id === $this->context->id();
    }
}
