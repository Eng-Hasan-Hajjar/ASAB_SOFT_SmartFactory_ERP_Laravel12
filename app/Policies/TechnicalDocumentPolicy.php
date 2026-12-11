<?php

namespace App\Policies;

class TechnicalDocumentPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'technical.view';

    protected string $managePermission = 'technical.manage';
}
