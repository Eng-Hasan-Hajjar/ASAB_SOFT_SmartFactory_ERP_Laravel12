<?php

namespace App\Policies;

class ShiftPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'shifts.view';

    protected string $managePermission = 'shifts.manage';
}
