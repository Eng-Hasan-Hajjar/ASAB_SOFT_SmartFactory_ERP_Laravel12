<?php

namespace App\Policies;

class EmploymentContractPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'contracts.view';

    protected string $managePermission = 'contracts.manage';
}
