<?php

namespace App\Policies;

class FacilityNodePolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'technical.view';

    protected string $managePermission = 'technical.manage';
}
