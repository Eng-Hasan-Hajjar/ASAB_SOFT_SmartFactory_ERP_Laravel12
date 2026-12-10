<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Role-based access matrix for the default role templates.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createFactory();
    }

    public static function matrix(): array
    {
        // path => [admin, manager, viewer] expected status
        return [
            'dashboard' => ['', 200, 200, 200],
            'members' => ['members', 200, 200, 403],
            'members create' => ['members/create', 200, 403, 403],
            'roles' => ['roles', 200, 200, 403],
            'roles create' => ['roles/create', 200, 403, 403],
            'settings' => ['settings', 200, 200, 403],
            'audit' => ['audit', 200, 200, 403],
        ];
    }

    #[DataProvider('matrix')]
    public function test_role_matrix(string $path, int $admin, int $manager, int $viewer): void
    {
        foreach (['admin' => $admin, 'manager' => $manager, 'viewer' => $viewer] as $role => $expected) {
            $user = $this->memberOf($this->tenant, $role);
            $this->actingAs($user)->get($this->factoryUrl($this->tenant, $path))->assertStatus($expected);
        }
    }

    public function test_navigation_only_shows_permitted_items(): void
    {
        $viewer = $this->memberOf($this->tenant, 'viewer');

        $this->actingAs($viewer)->get($this->factoryUrl($this->tenant))
            ->assertOk()
            ->assertSee('لوحة التحكم')
            ->assertDontSee('href="'.url($this->factoryUrl($this->tenant, 'members')).'"', false);
    }

    public function test_manager_can_view_settings_but_not_update(): void
    {
        $manager = $this->memberOf($this->tenant, 'manager');

        $this->actingAs($manager)->get($this->factoryUrl($this->tenant, 'settings'))->assertOk()->assertSee('يمكنك عرض هذه الإعدادات دون تعديلها');
        $this->actingAs($manager)->put($this->factoryUrl($this->tenant, 'settings'), ['name_ar' => 'x'])->assertForbidden();
    }

    public function test_user_with_no_roles_cannot_even_view_dashboard(): void
    {
        $user = $this->memberOf($this->tenant, 'viewer');
        $this->membershipOf($this->tenant, $user)->syncRoles([]);

        $this->actingAs($user)->get($this->factoryUrl($this->tenant))->assertForbidden();
    }

    public function test_owner_has_every_permission_implicitly(): void
    {
        $owner = $this->ownerOf($this->tenant);

        $this->inTenant($this->tenant, function () use ($owner) {
            foreach (app(PermissionRegistry::class)->all() as $permission) {
                $this->assertTrue(Gate::forUser($owner)->allows($permission), $permission);
            }
        });
    }

    public function test_permissions_are_denied_without_a_factory_context(): void
    {
        $owner = $this->ownerOf($this->tenant);

        $this->assertFalse(Gate::forUser($owner)->allows('members.view'));
    }

    public function test_custom_role_grants_exactly_its_permissions(): void
    {
        $owner = $this->ownerOf($this->tenant);
        $this->actingAs($owner)->post($this->factoryUrl($this->tenant, 'roles'), [
            'key' => 'auditor', 'name_ar' => 'مدقق', 'name_en' => 'Auditor', 'permissions' => ['dashboard.view', 'audit.view'],
        ])->assertRedirect();

        $auditor = $this->memberOf($this->tenant, 'auditor');

        $this->actingAs($auditor)->get($this->factoryUrl($this->tenant, 'audit'))->assertOk();
        $this->actingAs($auditor)->get($this->factoryUrl($this->tenant, 'members'))->assertForbidden();
    }
}
