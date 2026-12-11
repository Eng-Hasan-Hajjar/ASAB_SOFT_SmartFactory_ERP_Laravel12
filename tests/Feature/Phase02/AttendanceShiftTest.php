<?php

namespace Tests\Feature\Phase02;

use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\Tenant;
use App\Services\AttendanceService;
use App\Services\TenantSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

/** Shifts (incl. past midnight), attendance calculation, corrections, self-service. */
class AttendanceShiftTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-09 12:00:00'); // a Wednesday, UTC
        $this->tenant = $this->createFactory();
        // Keep the arithmetic simple: factory timezone = UTC.
        app(TenantSettings::class)->put($this->tenant, ['timezone' => 'UTC']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function shift(string $code, string $start, string $end, array $days = [0, 1, 2, 3, 4, 5, 6]): Shift
    {
        return $this->inTenant($this->tenant, fn () => Shift::create([
            'code' => $code, 'name_ar' => $code, 'name_en' => $code, 'kind' => 'custom', 'start_time' => $start, 'end_time' => $end,
            'break_minutes' => 30, 'grace_minutes' => 10, 'work_days' => $days,
        ]));
    }

    private function record(Employee $e, string $date, ?string $in, ?string $out): AttendanceRecord
    {
        return $this->inTenant($this->tenant, fn () => app(AttendanceService::class)->record(
            $e, Carbon::parse($date), $in ? Carbon::parse($in) : null, $out ? Carbon::parse($out) : null, 'manual', null,
        ));
    }

    public function test_day_shift_present_late_and_overtime(): void
    {
        $shift = $this->shift('DAY', '08:00', '16:00');
        $e = $this->employeeIn($this->tenant, ['shift_id' => $shift->id]);

        $onTime = $this->record($e, '2026-12-07', '2026-12-07 08:05', '2026-12-07 16:00');
        $this->assertSame('present', $onTime->status);           // within 10 min grace
        $this->assertSame(445, $onTime->worked_minutes);          // 08:05→16:00 = 475 - 30 break
        $this->assertSame(0, $onTime->late_minutes);

        $late = $this->record($e, '2026-12-08', '2026-12-08 08:40', '2026-12-08 18:00');
        $this->assertSame('late', $late->status);
        $this->assertSame(30, $late->late_minutes);               // 40 - 10 grace
        $this->assertSame(530 - 450, $late->overtime_minutes);    // 9h20-30m=530 vs planned 450
    }

    public function test_night_shift_crossing_midnight(): void
    {
        $night = $this->shift('NIGHT', '22:00', '06:00');
        $this->assertTrue($night->crossesMidnight());
        $this->assertSame(450, $night->plannedMinutes());

        $e = $this->employeeIn($this->tenant, ['shift_id' => $night->id]);
        $r = $this->record($e, '2026-12-07', '2026-12-07 22:00', '2026-12-08 06:00');

        $this->assertSame('present', $r->status);
        $this->assertSame(450, $r->worked_minutes);
        $this->assertSame(0, $r->early_leave_minutes);
        $this->assertSame('2026-12-07', $r->work_date->toDateString()); // belongs to the start day
    }

    public function test_check_out_before_check_in_is_refused(): void
    {
        $e = $this->employeeIn($this->tenant);
        $this->expectException(ValidationException::class);
        $this->record($e, '2026-12-07', '2026-12-07 10:00', '2026-12-07 09:00');
    }

    public function test_manual_entry_and_duplicate_refused_over_http(): void
    {
        $owner = $this->ownerOf($this->tenant);
        $e = $this->employeeIn($this->tenant);

        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'attendance'), [
            'employee_id' => $e->id, 'work_date' => '2026-12-08', 'check_in_at' => '2026-12-08T08:00', 'check_out_at' => '2026-12-08T16:00',
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'attendance'), [
            'employee_id' => $e->id, 'work_date' => '2026-12-08', 'check_in_at' => '2026-12-08T09:00',
        ])->assertSessionHasErrors('work_date');

        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, 'attendance?date=2026-12-08'))->assertOk()->assertSee('data-test="attendance-row"', false);
    }

    public function test_correction_requires_permission_and_reason_and_is_logged_immutably(): void
    {
        $e = $this->employeeIn($this->tenant);
        $r = $this->record($e, '2026-12-08', '2026-12-08 08:00', null);
        $this->assertSame('incomplete', $r->status);

        $clerk = $this->memberWith($this->tenant, ['attendance.view', 'attendance.manage']);
        $this->actingAs($clerk)->put($this->factoryUrl($this->tenant, "attendance/{$r->id}"), ['check_in_at' => '2026-12-08T08:00', 'check_out_at' => '2026-12-08T16:00', 'reason' => 'Forgot to clock out'])->assertForbidden();

        $hr = $this->memberWith($this->tenant, ['attendance.view', 'attendance.correct']);
        $this->actingAs($hr)->put($this->factoryUrl($this->tenant, "attendance/{$r->id}"), ['check_in_at' => '2026-12-08T08:00', 'check_out_at' => '2026-12-08T16:00'])->assertSessionHasErrors('reason');
        $this->actingAs($hr)->put($this->factoryUrl($this->tenant, "attendance/{$r->id}"), ['check_in_at' => '2026-12-08T08:00', 'check_out_at' => '2026-12-08T16:00', 'reason' => 'Forgot to clock out'])->assertRedirect();

        $this->assertSame('present', $r->fresh()->status);
        $correction = AttendanceCorrection::withoutTenancy()->firstOrFail();
        $this->assertSame('incomplete', $correction->old_values['status']);
        $this->assertSame('present', $correction->new_values['status']);
        $this->assertSame($hr->id, $correction->corrected_by);

        $this->expectException(LogicException::class);
        $correction->delete();
    }

    public function test_self_service_clock_in_and_out(): void
    {
        $user = $this->memberWith($this->tenant, ['attendance.self']);
        $e = $this->employeeIn($this->tenant, [], $user);

        Carbon::setTestNow('2026-12-09 08:00:00');
        $this->actingAs($user)->post($this->factoryUrl($this->tenant, 'me/clock'))->assertSessionHasNoErrors();
        Carbon::setTestNow('2026-12-09 16:30:00');
        $this->actingAs($user)->post($this->factoryUrl($this->tenant, 'me/clock'))->assertSessionHasNoErrors();
        $this->actingAs($user)->post($this->factoryUrl($this->tenant, 'me/clock'))->assertSessionHasErrors('clock');

        $r = AttendanceRecord::withoutTenancy()->where('employee_id', $e->id)->firstOrFail();
        $this->assertSame('self', $r->source);
        $this->assertSame(510, $r->worked_minutes);

        // Without attendance.self, or without a linked employee: refused.
        $other = $this->memberWith($this->tenant, ['dashboard.view']);
        $this->actingAs($other)->post($this->factoryUrl($this->tenant, 'me/clock'))->assertForbidden();
    }

    public function test_mark_absences_is_idempotent_and_respects_leave_and_off_days(): void
    {
        $shift = $this->shift('WD', '08:00', '16:00', [1, 2, 3]); // Mon-Wed
        $absent = $this->employeeIn($this->tenant, ['shift_id' => $shift->id]);
        $onLeave = $this->employeeIn($this->tenant, ['shift_id' => $shift->id]);
        $this->inTenant($this->tenant, function () use ($onLeave) {
            $type = LeaveType::create(['code' => 'A', 'name_ar' => 'سنوية', 'name_en' => 'Annual', 'requires_balance' => false]);
            LeaveRequest::create(['employee_id' => $onLeave->id, 'leave_type_id' => $type->id, 'start_date' => '2026-12-08', 'end_date' => '2026-12-08', 'days' => 1, 'status' => 'approved']);
        });

        $owner = $this->ownerOf($this->tenant);
        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'attendance/mark-absences'), ['date' => '2026-12-08'])->assertRedirect();
        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'attendance/mark-absences'), ['date' => '2026-12-08']);
        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'attendance/mark-absences'), ['date' => '2026-12-05']); // Saturday: off

        $this->assertSame(2, AttendanceRecord::withoutTenancy()->count());
        $this->assertSame('absent', AttendanceRecord::withoutTenancy()->where('employee_id', $absent->id)->value('status'));
        $this->assertSame('on_leave', AttendanceRecord::withoutTenancy()->where('employee_id', $onLeave->id)->value('status'));
    }

    public function test_monthly_report_export_and_roster(): void
    {
        $shift = $this->shift('DAY', '08:00', '16:00');
        $e = $this->employeeIn($this->tenant, ['shift_id' => $shift->id, 'employee_no' => 'RPT-1']);
        $this->record($e, '2026-12-07', '2026-12-07 08:00', '2026-12-07 16:00');
        $this->record($e, '2026-12-08', '2026-12-08 08:30', '2026-12-08 16:00');
        $owner = $this->ownerOf($this->tenant);

        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, 'attendance/report?month=2026-12'))->assertOk()->assertSee('RPT-1');
        $csv = $this->actingAs($owner)->get($this->factoryUrl($this->tenant, 'attendance/report/export?month=2026-12'))->assertOk()->streamedContent();
        $this->assertStringContainsString('RPT-1', $csv);

        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'shift-assignments'), ['employee_ids' => [$e->id], 'shift_id' => $shift->id, 'start_date' => '2026-12-01'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, 'roster?week=2026-12-07'))->assertOk()->assertSee('DAY');
    }

    public function test_attendance_of_another_factory_is_isolated(): void
    {
        $other = $this->createFactory();
        $foreign = $this->employeeIn($other);
        $r = $this->inTenant($other, fn () => app(AttendanceService::class)->record($foreign, Carbon::parse('2026-12-08'), Carbon::parse('2026-12-08 08:00'), null, 'manual', null));
        $owner = $this->ownerOf($this->tenant);

        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, "attendance/{$r->id}/correct"))->assertNotFound();
        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'attendance'), ['employee_id' => $foreign->id, 'work_date' => '2026-12-08'])->assertSessionHasErrors('employee_id');
    }
}
