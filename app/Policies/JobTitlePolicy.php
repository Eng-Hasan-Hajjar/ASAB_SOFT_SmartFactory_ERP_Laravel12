<?php

namespace App\Policies;

class JobTitlePolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'organization.view';

    protected string $managePermission = 'organization.manage';
}
