<?php

/*
|--------------------------------------------------------------------------
| Phase 02 factory routes — loaded inside the /f/{tenant} group (web.php)
|--------------------------------------------------------------------------
| Each module group carries `module:<key>` so an unlicensed module is
| refused on the server, not only hidden from the menu.
*/

use App\Http\Controllers\Tenant\AttachmentController;
use App\Http\Controllers\Tenant\Attendance\AttendanceController;
use App\Http\Controllers\Tenant\Attendance\ShiftAssignmentController;
use App\Http\Controllers\Tenant\Attendance\ShiftController;
use App\Http\Controllers\Tenant\Correspondence\CorrespondenceController;
use App\Http\Controllers\Tenant\Hr\ContractController;
use App\Http\Controllers\Tenant\Hr\EmployeeController;
use App\Http\Controllers\Tenant\Hr\SalaryComponentController;
use App\Http\Controllers\Tenant\Leaves\LeaveBalanceController;
use App\Http\Controllers\Tenant\Leaves\LeaveRequestController;
use App\Http\Controllers\Tenant\Leaves\LeaveTypeController;
use App\Http\Controllers\Tenant\MeController;
use App\Http\Controllers\Tenant\Organization\FacilityNodeController;
use App\Http\Controllers\Tenant\Organization\JobTitleController;
use App\Http\Controllers\Tenant\Organization\OrgUnitController;
use App\Http\Controllers\Tenant\Organization\PositionController;
use App\Http\Controllers\Tenant\Organization\TechnicalDocumentController;
use App\Http\Controllers\Tenant\ReportController;
use Illuminate\Support\Facades\Route;

/** index/create/store/show/edit/update + toggle/archive/restore. */
$lifecycle = function (string $uri, string $controller, string $param, bool $show = true, bool $toggle = true) {
    Route::get($uri, [$controller, 'index'])->name("$uri.index");
    Route::get("$uri/create", [$controller, 'create'])->name("$uri.create");
    Route::post($uri, [$controller, 'store'])->name("$uri.store");
    if ($show) {
        Route::get("$uri/{{$param}}", [$controller, 'show'])->name("$uri.show");
    }
    Route::get("$uri/{{$param}}/edit", [$controller, 'edit'])->name("$uri.edit");
    Route::put("$uri/{{$param}}", [$controller, 'update'])->name("$uri.update");
    if ($toggle) {
        Route::patch("$uri/{{$param}}/toggle", [$controller, 'toggle'])->name("$uri.toggle");
    }
    Route::delete("$uri/{{$param}}", [$controller, 'destroy'])->name("$uri.destroy");
    Route::patch("$uri/{{$param}}/restore", [$controller, 'restore'])->withTrashed()->name("$uri.restore");
};

// ---- Self-service -------------------------------------------------------
Route::get('me', [MeController::class, 'show'])->name('me');
Route::post('me/clock', [MeController::class, 'clock'])->middleware('module:attendance')->name('me.clock');

// ---- Reports --------------------------------------------------------------
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/headcount', [ReportController::class, 'headcount'])->middleware('module:hr')->name('reports.headcount');

// ---- Attachments (private files) ---------------------------------------
Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

// ---- F12 Organization & technical structure -----------------------------
Route::middleware('module:organization')->group(function () use ($lifecycle) {
    Route::get('org-units/chart', [OrgUnitController::class, 'chart'])->name('org-units.chart');
    $lifecycle('org-units', OrgUnitController::class, 'orgUnit');
    $lifecycle('positions', PositionController::class, 'position');
    $lifecycle('job-titles', JobTitleController::class, 'jobTitle', show: false);
    $lifecycle('facilities', FacilityNodeController::class, 'facility');
    $lifecycle('technical-documents', TechnicalDocumentController::class, 'technicalDocument', toggle: false);
    Route::post('technical-documents/{technicalDocument}/attachments', [TechnicalDocumentController::class, 'attach'])->name('technical-documents.attach');
});

// ---- F04 Employees, contracts, salary -----------------------------------
Route::middleware('module:hr')->group(function () use ($lifecycle) {
    $lifecycle('employees', EmployeeController::class, 'employee', toggle: false);
    Route::get('employees/{employee}/photo', [EmployeeController::class, 'photo'])->name('employees.photo');
    Route::post('employees/{employee}/documents', [EmployeeController::class, 'attach'])->name('employees.attach');
    Route::post('employees/{employee}/link-user', [EmployeeController::class, 'linkUser'])->name('employees.link-user');
    Route::delete('employees/{employee}/link-user', [EmployeeController::class, 'unlinkUser'])->name('employees.unlink-user');

    Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('employees/{employee}/contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('employees/{employee}/contracts', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
    Route::put('contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
    Route::get('contracts/{contract}/renew', [ContractController::class, 'renewForm'])->name('contracts.renew');
    Route::post('contracts/{contract}/renew', [ContractController::class, 'renew'])->name('contracts.renew.store');
    Route::patch('contracts/{contract}/terminate', [ContractController::class, 'terminate'])->name('contracts.terminate');
    Route::post('contracts/{contract}/attachments', [ContractController::class, 'attach'])->name('contracts.attach');

    Route::post('employees/{employee}/salary-components', [SalaryComponentController::class, 'store'])->name('salary-components.store');
    Route::delete('salary-components/{salaryComponent}', [SalaryComponentController::class, 'destroy'])->name('salary-components.destroy');
});

// ---- Attendance & shifts ---------------------------------------------------
Route::middleware('module:attendance')->group(function () use ($lifecycle) {
    $lifecycle('shifts', ShiftController::class, 'shift', show: false);
    Route::get('roster', [ShiftAssignmentController::class, 'roster'])->name('roster');
    Route::post('shift-assignments', [ShiftAssignmentController::class, 'store'])->name('shift-assignments.store');
    Route::delete('shift-assignments/{shiftAssignment}', [ShiftAssignmentController::class, 'destroy'])->name('shift-assignments.destroy');

    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::post('attendance/mark-absences', [AttendanceController::class, 'markAbsences'])->name('attendance.mark-absences');
    Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
    Route::get('attendance/report/export', [AttendanceController::class, 'export'])->name('attendance.export');
    Route::get('attendance/{attendanceRecord}/correct', [AttendanceController::class, 'correctForm'])->name('attendance.correct');
    Route::put('attendance/{attendanceRecord}', [AttendanceController::class, 'correct'])->name('attendance.correct.store');
});

// ---- Leaves ---------------------------------------------------------------
Route::middleware('module:leaves')->group(function () use ($lifecycle) {
    $lifecycle('leave-types', LeaveTypeController::class, 'leaveType', show: false);
    Route::get('leave-balances', [LeaveBalanceController::class, 'index'])->name('leave-balances.index');
    Route::put('leave-balances/{leaveBalance}', [LeaveBalanceController::class, 'update'])->name('leave-balances.update');

    Route::get('leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
    Route::get('leaves/calendar', [LeaveRequestController::class, 'calendar'])->name('leaves.calendar');
    Route::get('leaves/create', [LeaveRequestController::class, 'create'])->name('leaves.create');
    Route::post('leaves', [LeaveRequestController::class, 'store'])->name('leaves.store');
    Route::get('leaves/{leaveRequest}', [LeaveRequestController::class, 'show'])->name('leaves.show');
    Route::patch('leaves/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
    Route::patch('leaves/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');
    Route::patch('leaves/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->name('leaves.cancel');
});

// ---- F05 Correspondence ------------------------------------------------------
Route::middleware('module:correspondence')->prefix('correspondence')->name('correspondence.')->group(function () {
    Route::get('/', [CorrespondenceController::class, 'index'])->name('index');
    Route::get('export', [CorrespondenceController::class, 'export'])->name('export');
    Route::get('create', [CorrespondenceController::class, 'create'])->name('create');
    Route::post('/', [CorrespondenceController::class, 'store'])->name('store');
    Route::get('{correspondence}', [CorrespondenceController::class, 'show'])->name('show');
    Route::get('{correspondence}/print', [CorrespondenceController::class, 'print'])->name('print');
    Route::get('{correspondence}/edit', [CorrespondenceController::class, 'edit'])->name('edit');
    Route::put('{correspondence}', [CorrespondenceController::class, 'update'])->name('update');
    Route::post('{correspondence}/transition', [CorrespondenceController::class, 'transition'])->name('transition');
    Route::post('{correspondence}/assign', [CorrespondenceController::class, 'assign'])->name('assign');
    Route::post('{correspondence}/reply', [CorrespondenceController::class, 'reply'])->name('reply');
    Route::post('{correspondence}/note', [CorrespondenceController::class, 'note'])->name('note');
    Route::post('{correspondence}/link', [CorrespondenceController::class, 'link'])->name('link');
    Route::post('{correspondence}/attachments', [CorrespondenceController::class, 'attach'])->name('attach');
});
