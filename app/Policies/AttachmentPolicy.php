<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Correspondence;
use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Models\TechnicalDocument;
use App\Models\User;
use App\Tenancy\TenantContext;

/**
 * A file is only as visible as the record that owns it.
 */
class AttachmentPolicy
{
    public function download(User $user, Attachment $attachment): bool
    {
        $owner = $attachment->attachable;
        $tenant = app(TenantContext::class)->id();

        if (! $owner || $tenant === null || (int) $attachment->tenant_id !== $tenant || (int) $owner->tenant_id !== $tenant) {
            return false;
        }

        return match (true) {
            $owner instanceof Correspondence => $user->can('view', $owner),
            $owner instanceof Employee => $user->can('documents', $owner),
            $owner instanceof EmploymentContract => $user->can('contracts.view') && $user->can('salary.view'),
            $owner instanceof TechnicalDocument => $user->can('technical.view'),
            default => false,
        };
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        $owner = $attachment->attachable;

        return $this->download($user, $attachment) && match (true) {
            $owner instanceof Correspondence => $user->can('update', $owner),
            $owner instanceof Employee => $user->can('documents', $owner) && $user->can('employees.update'),
            $owner instanceof EmploymentContract => $user->can('contracts.manage'),
            $owner instanceof TechnicalDocument => $user->can('technical.manage'),
            default => false,
        };
    }
}
