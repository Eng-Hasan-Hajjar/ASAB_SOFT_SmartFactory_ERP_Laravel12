<?php

namespace Tests\Feature\Phase02;

use App\Models\Employee;
use App\Models\OrgUnit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PH02-03 — employee files, employee vs user, isolation. */
class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createFactory();
        $this->owner = $this->ownerOf($this->tenant);
    }

    private function payload(array $o = []): array
    {
        return array_merge(['employee_no' => 'EMP-100', 'name_ar' => 'سامي العامل', 'name_en' => 'Sami Worker', 'employment_type' => 'full_time', 'status' => 'active', 'hire_date' => '2024-01-01'], $o);
    }

    public function test_create_employee_without_login_account(): void
    {
        Storage::fake('local');

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'employees'), $this->payload([
            'photo' => UploadedFile::fake()->image('me.jpg', 50, 50),
        ]))->assertRedirect();

        $employee = Employee::withoutTenancy()->where('employee_no', 'EMP-100')->firstOrFail();
        $this->assertSame($this->tenant->id, $employee->tenant_id);
        $this->assertNull($employee->user_id);
        $this->assertStringStartsWith('tenants/'.$this->tenant->id.'/', $employee->photo_path);
        Storage::disk('local')->assertExists($employee->photo_path);

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "employees/{$employee->id}"))->assertOk()->assertSee('سامي العامل');
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "employees/{$employee->id}/photo"))->assertOk();
    }

    public function test_employee_number_is_unique_per_factory_only(): void
    {
        $this->employeeIn($this->tenant, ['employee_no' => 'EMP-100']);
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'employees'), $this->payload())->assertSessionHasErrors('employee_no');

        $other = $this->createFactory();
        $this->actingAs($this->ownerOf($other))->post($this->factoryUrl($other, 'employees'), $this->payload())->assertSessionHasNoErrors();
    }

    public function test_tenant_id_from_the_request_is_ignored(): void
    {
        $other = $this->createFactory();
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'employees'), $this->payload(['tenant_id' => $other->id]))->assertRedirect();

        $this->assertSame($this->tenant->id, Employee::withoutTenancy()->where('employee_no', 'EMP-100')->value('tenant_id'));
    }

    public function test_idor_on_related_ids_and_records_of_another_factory(): void
    {
        $other = $this->createFactory();
        $foreignUnit = $this->inTenant($other, fn () => OrgUnit::create(['type' => 'department', 'name_ar' => 'x', 'name_en' => 'x']));
        $foreignEmployee = $this->employeeIn($other, ['name_ar' => 'Foreign Person']);

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'employees'), $this->payload([
            'org_unit_id' => $foreignUnit->id, 'manager_id' => $foreignEmployee->id,
        ]))->assertSessionHasErrors(['org_unit_id', 'manager_id']);

        foreach (["employees/{$foreignEmployee->id}", "employees/{$foreignEmployee->id}/edit", "employees/{$foreignEmployee->id}/photo"] as $path) {
            $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, $path))->assertNotFound();
        }
        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "employees/{$foreignEmployee->id}"))->assertNotFound();
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'employees'))->assertDontSee('Foreign Person');
    }

    public function test_manager_chain_cannot_loop(): void
    {
        $boss = $this->employeeIn($this->tenant, ['employee_no' => 'B1']);
        $sub = $this->employeeIn($this->tenant, ['employee_no' => 'S1', 'manager_id' => $boss->id]);

        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "employees/{$boss->id}"), $this->payload([
            'employee_no' => 'B1', 'manager_id' => $sub->id,
        ]))->assertSessionHasErrors('manager_id');
    }

    public function test_link_existing_member_and_create_account_for_employee(): void
    {
        Notification::fake();
        $employee = $this->employeeIn($this->tenant);
        $member = $this->memberOf($this->tenant, 'viewer');
        $membership = $this->membershipOf($this->tenant, $member);

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "employees/{$employee->id}/link-user"), ['membership_id' => $membership->id])->assertSessionHasNoErrors();
        $this->assertSame($member->id, $employee->fresh()->user_id);

        // Same account cannot be linked twice.
        $second = $this->employeeIn($this->tenant);
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "employees/{$second->id}/link-user"), ['membership_id' => $membership->id])->assertSessionHasErrors('membership_id');

        // Create a brand-new account via the invite flow.
        $roleId = $this->roleOf($this->tenant, 'employee')->id;
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "employees/{$second->id}/link-user"), ['email' => 'new.worker@example.com', 'roles' => [$roleId]])->assertSessionHasNoErrors();
        $newUser = User::where('email', 'new.worker@example.com')->firstOrFail();
        $this->assertSame($newUser->id, $second->fresh()->user_id);
        $this->assertTrue($newUser->belongsToTenant($this->tenant));
        Notification::assertSentTo($newUser, ResetPassword::class);
    }

    public function test_membership_of_another_factory_cannot_be_linked(): void
    {
        $other = $this->createFactory();
        $foreignMembership = $this->membershipOf($other, $this->ownerOf($other));
        $employee = $this->employeeIn($this->tenant);

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "employees/{$employee->id}/link-user"), ['membership_id' => $foreignMembership->id])
            ->assertSessionHasErrors('membership_id');
        $this->assertNull($employee->fresh()->user_id);
    }

    public function test_employee_sees_own_file_without_hr_permission_but_not_others(): void
    {
        $user = $this->memberWith($this->tenant, ['dashboard.view']);
        $mine = $this->employeeIn($this->tenant, ['name_ar' => 'ملفي'], $user);
        $someoneElse = $this->employeeIn($this->tenant);

        $this->actingAs($user)->get($this->factoryUrl($this->tenant, "employees/{$mine->id}"))->assertOk()->assertSee('ملفي');
        $this->actingAs($user)->get($this->factoryUrl($this->tenant, "employees/{$someoneElse->id}"))->assertForbidden();
        $this->actingAs($user)->get($this->factoryUrl($this->tenant, 'employees'))->assertForbidden();
    }

    public function test_archive_and_restore_employee(): void
    {
        $employee = $this->employeeIn($this->tenant, ['employee_no' => 'ARCH-1']);
        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "employees/{$employee->id}"))->assertRedirect();
        $this->assertSoftDeleted('employees', ['id' => $employee->id]);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'employees?state=archived'))->assertSee('ARCH-1');
        $this->actingAs($this->owner)->patch($this->factoryUrl($this->tenant, "employees/{$employee->id}/restore"))->assertRedirect();
        $this->assertNotSoftDeleted('employees', ['id' => $employee->id]);
    }
}
