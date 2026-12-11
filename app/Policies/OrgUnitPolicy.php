<?php

namespace App\Policies;

class OrgUnitPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'organization.view';

    protected string $managePermission = 'organization.manage';
}
