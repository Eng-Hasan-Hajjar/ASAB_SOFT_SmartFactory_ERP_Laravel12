<?php

namespace App\Policies;

class PositionPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'organization.view';

    protected string $managePermission = 'organization.manage';
}
