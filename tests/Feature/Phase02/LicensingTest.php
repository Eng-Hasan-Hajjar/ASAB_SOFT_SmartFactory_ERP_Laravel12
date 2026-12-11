<?php

namespace Tests\Feature\Phase02;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\TenantLicenseEvent;
use App\Models\User;
use App\Services\LicenseManager;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

/** PH02-01 — commercial licensing enforced on the backend. */
class LicensingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return tap(User::factory()->create(), fn ($u) => $u->forceFill(['is_platform_admin' => true])->save());
    }

    public function test_phase01_factories_keep_working_with_null_licence_fields(): void
    {
        $tenant = $this->createFactory();

        $this->assertNull($tenant->license_ends_at);
        $this->assertNull($tenant->enabled_modules);
        $this->assertNull($tenant->max_users);
        $this->assertTrue($tenant->fresh()->isActive());
        $this->actingAs($this->ownerOf($tenant))->get($this->factoryUrl($tenant, 'employees'))->assertOk();
    }

    public function test_expired_licence_blocks_access_but_keeps_data_and_renewal_restores_it(): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);
        $employee = $this->employeeIn($tenant, ['name_ar' => 'Kept Employee']);
        $tenant->forceFill(['license_ends_at' => today()->subDay()])->save();

        $this->assertSame('expired', $tenant->fresh()->effectiveStatus());
        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertForbidden()->assertSee('انتهى الترخيص');
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'deleted_at' => null]);

        app(LicenseManager::class)->renew($tenant->fresh(), today()->addYear(), 'Paid', $this->admin());

        $this->actingAs($owner)->get($this->factoryUrl($tenant, 'employees'))->assertOk()->assertSee('Kept Employee');
        $this->assertTrue(TenantLicenseEvent::where('tenant_id', $tenant->id)->where('action', 'renewed')->exists());
    }

    public function test_nightly_command_persists_expiry_and_logs_it(): void
    {
        $expired = $this->createFactory(['license_ends_at' => today()->subDays(2)]);
        $valid = $this->createFactory(['license_ends_at' => today()->addDays(5)]);

        $this->artisan('erp:licenses:expire')->assertSuccessful();

        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertSame('active', $valid->fresh()->status);
        $this->assertTrue(TenantLicenseEvent::where('tenant_id', $expired->id)->where('action', 'expired')->exists());
    }

    public function test_suspension_requires_a_reason_and_shows_it(): void
    {
        $admin = $this->admin();
        $tenant = $this->createFactory();

        $this->actingAs($admin)->patch("/platform/tenants/{$tenant->slug}/status", ['status' => 'suspended'])->assertSessionHasErrors('reason');
        $this->assertSame('active', $tenant->fresh()->status);

        $this->actingAs($admin)->patch("/platform/tenants/{$tenant->slug}/status", ['status' => 'suspended', 'reason' => 'Overdue subscription'])->assertRedirect();
        $this->actingAs($this->ownerOf($tenant))->get($this->factoryUrl($tenant))->assertForbidden()->assertSee('Overdue subscription');

        $event = TenantLicenseEvent::where('tenant_id', $tenant->id)->where('action', 'status_changed')->firstOrFail();
        $this->assertSame('Overdue subscription', $event->reason);
    }

    public function test_inactive_and_trial_statuses(): void
    {
        $trial = $this->createFactory(['status' => 'trial', 'license_type' => 'trial', 'license_ends_at' => today()->addDays(14)]);
        $this->actingAs($this->ownerOf($trial))->get($this->factoryUrl($trial))->assertOk();

        app(LicenseManager::class)->changeStatus($trial, 'inactive', 'Contract ended', null);
        $this->actingAs($this->ownerOf($trial))->get($this->factoryUrl($trial))->assertForbidden();
    }

    public function test_licence_events_are_immutable(): void
    {
        $tenant = $this->createFactory();
        $event = app(LicenseManager::class)->record($tenant, 'renewed', null);

        $this->expectException(LogicException::class);
        $event->update(['action' => 'tampered']);
    }

    public function test_user_limit_is_enforced_on_invite_and_reactivation(): void
    {
        $tenant = $this->createFactory(['max_users' => 2]);
        $owner = $this->ownerOf($tenant);
        $member = $this->memberOf($tenant, 'viewer'); // 2/2 seats used
        $viewerRole = $this->roleOf($tenant, 'viewer')->id;

        $this->actingAs($owner)->post($this->factoryUrl($tenant, 'members'), ['name' => 'Third', 'email' => 'third@example.com', 'roles' => [$viewerRole]])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'third@example.com']);

        $membership = $this->membershipOf($tenant, $member);
        $this->actingAs($owner)->patch($this->factoryUrl($tenant, "members/{$membership->id}/suspend"));
        $this->actingAs($owner)->post($this->factoryUrl($tenant, 'members'), ['name' => 'Third', 'email' => 'third@example.com', 'roles' => [$viewerRole]])->assertSessionHasNoErrors();

        // Now full again: reactivating the suspended member is refused.
        $this->actingAs($owner)->patch($this->factoryUrl($tenant, "members/{$membership->id}/activate"))->assertSessionHasErrors('general');
        $this->assertSame(Membership::STATUS_SUSPENDED, $membership->fresh()->status);
    }

    public function test_unlicensed_module_is_refused_on_the_server_and_locked_in_menu(): void
    {
        $tenant = $this->createFactory(['enabled_modules' => ['organization']]);
        $owner = $this->ownerOf($tenant);

        $this->actingAs($owner)->get($this->factoryUrl($tenant, 'employees'))->assertForbidden()->assertSee('الوحدة غير مشمولة بترخيصك');
        $this->actingAs($owner)->post($this->factoryUrl($tenant, 'employees'), ['employee_no' => 'X1', 'name_ar' => 'x'])->assertForbidden();
        $this->actingAs($owner)->get($this->factoryUrl($tenant, 'correspondence'))->assertForbidden();
        $this->actingAs($owner)->get($this->factoryUrl($tenant, 'org-units'))->assertOk();

        $this->inTenant($tenant, function () use ($owner) {
            $this->assertFalse(Gate::forUser($owner)->allows('employees.view'));
            $this->assertTrue(Gate::forUser($owner)->allows('organization.view'));
        });

        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertSee('data-test="nav-locked"', false);
    }

    public function test_platform_admin_creates_factory_with_licence_and_modules(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/platform/tenants', [
            'name_ar' => 'مصنع البلاستيك', 'name_en' => 'Plastics Plant', 'industry' => 'plastics', 'city' => 'Homs',
            'contact_person' => 'Mr. Contact', 'license_type' => 'trial', 'license_starts_at' => today()->toDateString(),
            'license_ends_at' => today()->addDays(30)->toDateString(), 'max_users' => 5, 'all_modules' => '0',
            'enabled_modules' => ['organization', 'hr'], 'owner_name' => 'Plastic Owner', 'owner_email' => 'plastic@example.com',
        ])->assertRedirect('/platform/tenants');

        $tenant = Tenant::where('slug', 'plastics-plant')->firstOrFail();
        $this->assertSame('trial', $tenant->status);
        $this->assertSame(['organization', 'hr'], $tenant->enabled_modules);
        $this->assertSame(5, $tenant->max_users);
        $this->assertSame(30, $tenant->licenseDaysRemaining());
        $this->assertTrue(TenantLicenseEvent::where('tenant_id', $tenant->id)->where('action', 'created')->exists());
        Notification::assertSentTo(User::where('email', 'plastic@example.com')->first(), ResetPassword::class);
    }

    public function test_licence_edits_are_logged_with_changes(): void
    {
        $admin = $this->admin();
        $tenant = $this->createFactory();

        $this->actingAs($admin)->put("/platform/tenants/{$tenant->slug}", [
            'name_ar' => $tenant->name_ar, 'name_en' => $tenant->name_en, 'industry' => 'metal',
            'license_type' => 'enterprise', 'max_users' => 50, 'all_modules' => '1',
        ])->assertRedirect();

        $event = TenantLicenseEvent::where('tenant_id', $tenant->id)->where('action', 'license_updated')->firstOrFail();
        $this->assertSame('enterprise', $event->changes['license_type']['to']);
        $this->assertSame(50, $event->changes['max_users']['to']);
    }

    public function test_platform_statistics_and_filters_use_effective_status(): void
    {
        $admin = $this->admin();
        $this->createFactory(['name_en' => 'Alive One']);
        $this->createFactory(['name_en' => 'Dead One', 'license_ends_at' => today()->subDay()]);
        $this->createFactory(['name_en' => 'Trial One', 'status' => 'trial']);

        $this->actingAs($admin)->get('/platform/tenants?status=expired')->assertOk()->assertSee('dead-one')->assertDontSee('alive-one');
        $this->actingAs($admin)->get('/platform/tenants?status=trial')->assertOk()->assertSee('trial-one')->assertDontSee('dead-one');
        $this->actingAs($admin)->get('/platform/tenants/'.Tenant::where('slug', 'dead-one')->value('slug'))->assertOk()->assertSee('data-test="days-left"', false);
    }

    public function test_platform_admin_still_has_no_access_to_factory_data(): void
    {
        $tenant = $this->createFactory();

        $this->actingAs($this->admin())->get($this->factoryUrl($tenant, 'employees'))->assertNotFound();
        $this->actingAs($this->admin())->get($this->factoryUrl($tenant, 'correspondence'))->assertNotFound();
    }
}
