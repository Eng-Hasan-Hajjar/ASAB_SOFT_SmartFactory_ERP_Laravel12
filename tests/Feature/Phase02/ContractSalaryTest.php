<?php

namespace Tests\Feature\Phase02;

use App\Models\Attachment;
use App\Models\EmploymentContract;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Contracts & salary are sensitive data behind separate permissions. */
class ContractSalaryTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createFactory();
    }

    private function contract(array $o = []): EmploymentContract
    {
        $employee = $this->employeeIn($this->tenant);

        return $this->inTenant($this->tenant, fn () => $employee->contracts()->create(array_merge([
            'contract_no' => 'C-'.$employee->id, 'contract_type' => 'permanent', 'start_date' => '2024-01-01', 'status' => 'active',
            'basic_salary' => 987654.32, 'currency' => 'USD',
        ], $o)));
    }

    public function test_contract_viewer_without_salary_permission_never_sees_amounts(): void
    {
        $contract = $this->contract();
        $hrClerk = $this->memberWith($this->tenant, ['employees.view', 'contracts.view']);

        $this->actingAs($hrClerk)->get($this->factoryUrl($this->tenant, "employees/{$contract->employee_id}?tab=contracts"))
            ->assertOk()->assertSee($contract->contract_no)->assertDontSee('987,654.32')->assertDontSee('data-test="salary"', false);
        $this->actingAs($hrClerk)->get($this->factoryUrl($this->tenant, 'contracts'))->assertOk()->assertDontSee('987,654.32');

        $payroll = $this->memberWith($this->tenant, ['employees.view', 'contracts.view', 'salary.view']);
        $this->actingAs($payroll)->get($this->factoryUrl($this->tenant, "employees/{$contract->employee_id}?tab=contracts"))->assertSee('987,654.32');
    }

    public function test_salary_cannot_be_changed_without_salary_manage(): void
    {
        $contract = $this->contract();
        $manager = $this->memberWith($this->tenant, ['contracts.view', 'contracts.manage']);

        $this->actingAs($manager)->put($this->factoryUrl($this->tenant, "contracts/{$contract->id}"), [
            'contract_type' => 'permanent', 'start_date' => '2024-01-01', 'status' => 'active', 'basic_salary' => 1, 'currency' => 'EUR',
        ])->assertRedirect();

        $this->assertSame('987654.32', $contract->fresh()->basic_salary);
        $this->assertSame('USD', $contract->fresh()->currency);
    }

    public function test_salary_components_require_salary_manage(): void
    {
        $employee = $this->employeeIn($this->tenant);
        $payload = ['kind' => 'allowance', 'name' => 'Housing', 'amount' => 100, 'currency' => 'USD', 'effective_from' => '2025-01-01'];

        $this->actingAs($this->memberWith($this->tenant, ['salary.view']))->post($this->factoryUrl($this->tenant, "employees/{$employee->id}/salary-components"), $payload)->assertForbidden();
        $this->actingAs($this->memberWith($this->tenant, ['salary.view', 'salary.manage']))->post($this->factoryUrl($this->tenant, "employees/{$employee->id}/salary-components"), $payload)->assertRedirect();
        $this->assertDatabaseHas('salary_components', ['employee_id' => $employee->id, 'name' => 'Housing']);
    }

    public function test_audit_log_masks_salary_for_users_without_salary_view(): void
    {
        $contract = $this->contract();
        $this->inTenant($this->tenant, fn () => $contract->update(['basic_salary' => 111222.00]));

        $auditor = $this->memberWith($this->tenant, ['audit.view']);
        $this->actingAs($auditor)->get($this->factoryUrl($this->tenant, 'audit?event=contract.'))
            ->assertOk()->assertSee('data-test="masked"', false)->assertDontSee('111222');

        $this->actingAs($this->ownerOf($this->tenant))->get($this->factoryUrl($this->tenant, 'audit?event=contract.'))->assertSee('111222');
    }

    public function test_renewal_creates_linked_contract_and_keeps_history(): void
    {
        $contract = $this->contract(['contract_type' => 'fixed_term', 'end_date' => today()->addDays(5)]);
        $owner = $this->ownerOf($this->tenant);

        $this->actingAs($owner)->get($this->factoryUrl($this->tenant, 'contracts?expiring=1'))->assertSee('data-test="contract-alert"', false)->assertSee($contract->contract_no);

        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, "contracts/{$contract->id}/renew"), [
            'start_date' => today()->addDays(6)->toDateString(), 'end_date' => today()->addYear()->toDateString(), 'basic_salary' => 1200,
        ])->assertRedirect();

        $this->assertSame('renewed', $contract->fresh()->status);
        $new = EmploymentContract::withoutTenancy()->where('renewed_from_id', $contract->id)->firstOrFail();
        $this->assertSame('active', $new->status);
        $this->assertSame('1200.00', $new->basic_salary);
        $this->assertNotSame($contract->contract_no, $new->contract_no);
    }

    public function test_contract_files_need_salary_view_to_download(): void
    {
        Storage::fake('local');
        $contract = $this->contract();
        $owner = $this->ownerOf($this->tenant);

        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, "contracts/{$contract->id}/attachments"), [
            'file' => UploadedFile::fake()->createWithContent('signed.pdf', "%PDF-1.4\n%x\n"),
        ])->assertSessionHasNoErrors();
        $file = Attachment::withoutTenancy()->firstOrFail();

        $this->actingAs($this->memberWith($this->tenant, ['contracts.view']))->get($this->factoryUrl($this->tenant, "attachments/{$file->id}"))->assertNotFound();
        $this->actingAs($this->memberWith($this->tenant, ['contracts.view', 'salary.view']))->get($this->factoryUrl($this->tenant, "attachments/{$file->id}"))->assertOk();
    }
}
