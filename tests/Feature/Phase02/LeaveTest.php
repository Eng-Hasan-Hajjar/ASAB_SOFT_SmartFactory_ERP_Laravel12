<?php

namespace Tests\Feature\Phase02;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OrgUnit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Leave workflow: balances, overlap rules, separation of duties, department managers. */
class LeaveTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private LeaveType $annual;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-03-02 09:00:00');
        $this->tenant = $this->createFactory();
        $this->annual = $this->inTenant($this->tenant, fn () => LeaveType::create(['code' => 'ANN', 'name_ar' => 'سنوية', 'name_en' => 'Annual', 'annual_days' => 5]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: User, 1: Employee} */
    private function staff(array $perms = ['leaves.request'], array $attrs = []): array
    {
        $user = $this->memberWith($this->tenant, $perms);

        return [$user, $this->employeeIn($this->tenant, $attrs, $user)];
    }

    private function request(User $user, string $from, string $to, ?int $employeeId = null)
    {
        return $this->actingAs($user)->post($this->factoryUrl($this->tenant, 'leaves'), array_filter([
            'leave_type_id' => $this->annual->id, 'start_date' => $from, 'end_date' => $to, 'employee_id' => $employeeId, 'reason' => 'Rest',
        ]));
    }

    public function test_request_approve_and_balance_deduction(): void
    {
        [$user, $employee] = $this->staff();
        $this->request($user, '2026-03-10', '2026-03-12')->assertSessionHasNoErrors();
        $leave = LeaveRequest::withoutTenancy()->firstOrFail();
        $this->assertSame('3.0', $leave->days);

        $owner = $this->ownerOf($this->tenant);
        $this->actingAs($owner)->patch($this->factoryUrl($this->tenant, "leaves/{$leave->id}/approve"))->assertRedirect();

        $this->assertSame('approved', $leave->fresh()->status);
        $balance = LeaveBalance::withoutTenancy()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(2.0, $balance->remaining());
        $this->assertSame(['requested', 'approved'], $this->inTenant($this->tenant, fn () => $leave->actions()->pluck('action')->all()));
        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, "leaves/{$leave->id}"))->assertSee('data-test="leave-action"', false);
    }

    public function test_overlapping_and_over_balance_requests_are_refused(): void
    {
        [$user] = $this->staff();
        $this->request($user, '2026-03-10', '2026-03-12')->assertSessionHasNoErrors();
        $this->request($user, '2026-03-12', '2026-03-13')->assertSessionHasErrors('start_date');       // overlap
        $this->request($user, '2026-04-01', '2026-04-03')->assertSessionHasErrors('leave_type_id');   // 3 pending + 3 > 5
        $this->request($user, '2026-12-30', '2027-01-02')->assertSessionHasErrors('end_date');        // spans years
    }

    public function test_nobody_approves_their_own_request(): void
    {
        [$user] = $this->staff(['leaves.request', 'leaves.manage']);
        $this->request($user, '2026-03-10', '2026-03-10');
        $leave = LeaveRequest::withoutTenancy()->firstOrFail();

        $this->actingAs($user)->patch($this->factoryUrl($this->tenant, "leaves/{$leave->id}/approve"))->assertForbidden();
        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_department_manager_approves_only_own_staff(): void
    {
        [$managerUser, $managerEmp] = $this->staff(['leaves.request', 'leaves.approve']);
        $unit = $this->inTenant($this->tenant, fn () => OrgUnit::create(['type' => 'department', 'name_ar' => 'إنتاج', 'name_en' => 'Prod', 'manager_employee_id' => $managerEmp->id]));
        $otherUnit = $this->inTenant($this->tenant, fn () => OrgUnit::create(['type' => 'department', 'name_ar' => 'جودة', 'name_en' => 'QA']));

        [$mine] = $this->staff(['leaves.request'], ['org_unit_id' => $unit->id]);
        [$notMine] = $this->staff(['leaves.request'], ['org_unit_id' => $otherUnit->id]);
        $this->request($mine, '2026-03-10', '2026-03-10');
        $this->request($notMine, '2026-03-11', '2026-03-11');
        [$leaveMine, $leaveOther] = LeaveRequest::withoutTenancy()->orderBy('id')->get()->all();
        $nameMine = Employee::withoutTenancy()->find($leaveMine->employee_id)->name_ar;
        $nameOther = Employee::withoutTenancy()->find($leaveOther->employee_id)->name_ar;

        // The manager's list shows only their staff.
        $this->actingAs($managerUser)->get($this->factoryUrl($this->tenant, 'leaves'))->assertOk()->assertSee($nameMine)->assertDontSee($nameOther);

        $this->actingAs($managerUser)->patch($this->factoryUrl($this->tenant, "leaves/{$leaveOther->id}/approve"))->assertForbidden();
        $this->actingAs($managerUser)->patch($this->factoryUrl($this->tenant, "leaves/{$leaveMine->id}/approve"))->assertRedirect();
        $this->assertSame('approved', $leaveMine->fresh()->status);
    }

    public function test_reject_needs_reason_and_cancel_restores_balance(): void
    {
        [$user, $employee] = $this->staff();
        $owner = $this->ownerOf($this->tenant);
        $this->request($user, '2026-03-10', '2026-03-11');
        $this->request($user, '2026-03-20', '2026-03-20');
        [$a, $b] = LeaveRequest::withoutTenancy()->orderBy('id')->get()->all();

        $this->actingAs($owner)->patch($this->factoryUrl($this->tenant, "leaves/{$a->id}/reject"), [])->assertSessionHasErrors('decision_note');
        $this->actingAs($owner)->patch($this->factoryUrl($this->tenant, "leaves/{$a->id}/reject"), ['decision_note' => 'Peak season'])->assertRedirect();
        $this->assertSame('rejected', $a->fresh()->status);

        $this->actingAs($owner)->patch($this->factoryUrl($this->tenant, "leaves/{$b->id}/approve"));
        $this->assertSame(4.0, LeaveBalance::withoutTenancy()->where('employee_id', $employee->id)->first()->remaining());

        $this->actingAs($user)->patch($this->factoryUrl($this->tenant, "leaves/{$b->id}/cancel"))->assertRedirect();
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->assertSame(5.0, LeaveBalance::withoutTenancy()->where('employee_id', $employee->id)->first()->remaining());
    }

    public function test_requesting_for_someone_else_requires_leaves_manage(): void
    {
        [$user] = $this->staff();
        $colleague = $this->employeeIn($this->tenant);

        $this->request($user, '2026-03-10', '2026-03-10', $colleague->id)->assertForbidden();
        $hr = $this->memberWith($this->tenant, ['leaves.manage']);
        $this->request($hr, '2026-03-10', '2026-03-10', $colleague->id)->assertSessionHasNoErrors();
    }

    public function test_leave_appears_in_employee_file_and_calendar_and_is_isolated(): void
    {
        [$user, $employee] = $this->staff();
        $this->request($user, '2026-03-10', '2026-03-10');
        $leave = LeaveRequest::withoutTenancy()->firstOrFail();
        $this->actingAs($this->ownerOf($this->tenant))->patch($this->factoryUrl($this->tenant, "leaves/{$leave->id}/approve"));

        $owner = $this->ownerOf($this->tenant);
        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, "employees/{$employee->id}?tab=leaves"))->assertSee('2026-03-10');
        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, 'leaves/calendar?month=2026-03'))->assertOk()->assertSee($employee->name_ar);

        $other = $this->createFactory();
        $this->actingAs($this->ownerOf($other))->get($this->factoryUrl($other, "leaves/{$leave->id}"))->assertNotFound();
        $this->actingAs($this->ownerOf($other))->patch($this->factoryUrl($other, "leaves/{$leave->id}/cancel"))->assertNotFound();
    }
}
