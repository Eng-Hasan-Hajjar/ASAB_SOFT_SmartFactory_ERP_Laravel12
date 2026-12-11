<?php

namespace App\Policies;

class LeaveTypePolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'leaves.manage';

    protected string $managePermission = 'leaves.manage';
}
