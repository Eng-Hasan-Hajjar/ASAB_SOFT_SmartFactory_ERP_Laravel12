<?php

namespace Tests\Feature\Tenant;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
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

    public function test_create_role_with_permissions(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'roles'), [
            'key' => 'quality_inspector', 'name_ar' => 'مفتش جودة', 'name_en' => 'Quality inspector',
            'permissions' => ['dashboard.view', 'members.view'],
        ])->assertRedirect($this->factoryUrl($this->tenant, 'roles'));

        $role = Role::withoutTenancy()->where('tenant_id', $this->tenant->id)->where('key', 'quality_inspector')->firstOrFail();
        $this->assertEqualsCanonicalizing(['dashboard.view', 'members.view'], $role->permissions()->pluck('key')->all());
        $this->assertTrue(AuditLog::where('event', 'role.created')->exists());
    }

    public function test_role_key_validation_and_uniqueness_per_factory(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'roles'), [
            'key' => 'Bad Key!', 'name_ar' => 'x', 'name_en' => 'x',
        ])->assertSessionHasErrors('key');

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'roles'), [
            'key' => 'viewer', 'name_ar' => 'x', 'name_en' => 'x',
        ])->assertSessionHasErrors('key');

        // Same key is fine in another factory.
        $other = $this->createFactory();
        $this->actingAs($this->ownerOf($other))->post($this->factoryUrl($other, 'roles'), [
            'key' => 'shift_lead', 'name_ar' => 'x', 'name_en' => 'x',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'roles'), [
            'key' => 'shift_lead', 'name_ar' => 'x', 'name_en' => 'x',
        ])->assertSessionHasNoErrors();
    }

    public function test_unknown_permissions_are_rejected(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'roles'), [
            'key' => 'hacker', 'name_ar' => 'x', 'name_en' => 'x', 'permissions' => ['platform.god_mode'],
        ])->assertSessionHasErrors('permissions.0');
    }

    public function test_update_role_permissions_is_audited(): void
    {
        $role = $this->roleOf($this->tenant, 'viewer');

        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "roles/{$role->id}"), [
            'name_ar' => 'اطلاع', 'name_en' => 'Read only', 'permissions' => ['dashboard.view', 'audit.view'],
        ])->assertRedirect();

        $this->assertEqualsCanonicalizing(['dashboard.view', 'audit.view'], $role->permissions()->pluck('key')->all());
        $this->assertSame('Read only', $role->fresh()->name_en);
        $log = AuditLog::where('event', 'role.permissions_changed')->latest('id')->firstOrFail();
        // Phase 02: the viewer template also carries self-service permissions.
        $this->assertContains('dashboard.view', $log->old_values['permissions']);
        $this->assertNotContains('audit.view', $log->old_values['permissions']);
    }

    public function test_role_key_cannot_be_changed(): void
    {
        $role = $this->roleOf($this->tenant, 'viewer');

        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "roles/{$role->id}"), [
            'key' => 'renamed', 'name_ar' => 'x', 'name_en' => 'x',
        ])->assertSessionHasErrors('key');
    }

    public function test_system_owner_role_is_locked(): void
    {
        $owner = $this->roleOf($this->tenant, 'owner');

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "roles/{$owner->id}/edit"))->assertForbidden();
        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "roles/{$owner->id}"), ['name_ar' => 'x', 'name_en' => 'x'])->assertForbidden();
        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "roles/{$owner->id}"))->assertForbidden();
    }

    public function test_assigned_role_cannot_be_deleted_but_unused_role_can(): void
    {
        $this->memberOf($this->tenant, 'viewer');
        $viewer = $this->roleOf($this->tenant, 'viewer');
        $manager = $this->roleOf($this->tenant, 'manager');

        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "roles/{$viewer->id}"))->assertSessionHasErrors('role');
        $this->assertNotNull($viewer->fresh());

        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "roles/{$manager->id}"))->assertRedirect();
        $this->assertNull(Role::withoutTenancy()->find($manager->id));
    }

    public function test_manager_cannot_modify_roles(): void
    {
        $manager = $this->memberOf($this->tenant, 'manager');
        $viewer = $this->roleOf($this->tenant, 'viewer');

        $this->actingAs($manager)->put($this->factoryUrl($this->tenant, "roles/{$viewer->id}"), [
            'name_ar' => 'x', 'name_en' => 'x', 'permissions' => app(PermissionRegistry::class)->all(),
        ])->assertForbidden();
    }
}
