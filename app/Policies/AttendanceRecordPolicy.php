<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'attendance.view';

    protected string $managePermission = 'attendance.manage';

    public function correct(User $user, AttendanceRecord $record): bool
    {
        return $this->sameTenant($record) && $user->can('attendance.correct');
    }
}
