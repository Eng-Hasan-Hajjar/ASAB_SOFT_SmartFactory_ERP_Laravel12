<?php

namespace Tests\Feature\Tenancy;

use App\Models\Membership;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Tenancy\MissingTenantException;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $a;

    private Tenant $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->createFactory(['name_en' => 'Alpha Factory']);
        $this->b = $this->createFactory(['name_en' => 'Beta Factory']);
    }

    public function test_member_can_open_own_factory(): void
    {
        $this->actingAs($this->ownerOf($this->a))
            ->get($this->factoryUrl($this->a))
            ->assertOk()
            ->assertSee($this->a->name_ar);
    }

    public function test_non_member_gets_404_on_every_route_of_another_factory(): void
    {
        $owner = $this->ownerOf($this->a);

        foreach (['', 'members', 'members/create', 'roles', 'roles/create', 'settings', 'audit'] as $path) {
            $this->actingAs($owner)->get($this->factoryUrl($this->b, $path))->assertNotFound();
        }

        $this->actingAs($owner)->post($this->factoryUrl($this->b, 'members'), [
            'name' => 'X', 'email' => 'x@example.com', 'roles' => [$this->roleOf($this->b, 'viewer')->id],
        ])->assertNotFound();

        $this->actingAs($owner)->put($this->factoryUrl($this->b, 'settings'), ['name_ar' => 'hack'])->assertNotFound();
        $this->assertNotSame('hack', $this->b->fresh()->name_ar);
    }

    public function test_unknown_factory_slug_returns_404(): void
    {
        $this->actingAs($this->ownerOf($this->a))->get('/f/does-not-exist')->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get($this->factoryUrl($this->a))->assertRedirect('/login');
    }

    public function test_route_model_binding_cannot_reach_records_of_another_factory(): void
    {
        $owner = $this->ownerOf($this->a);
        $foreignMember = $this->membershipOf($this->b, $this->ownerOf($this->b));
        $foreignRole = $this->roleOf($this->b, 'manager');

        // Using factory A's URL but an id that belongs to factory B.
        $this->actingAs($owner)->get($this->factoryUrl($this->a, "members/{$foreignMember->id}/edit"))->assertNotFound();
        $this->actingAs($owner)->patch($this->factoryUrl($this->a, "members/{$foreignMember->id}/suspend"))->assertNotFound();
        $this->actingAs($owner)->delete($this->factoryUrl($this->a, "members/{$foreignMember->id}"))->assertNotFound();
        $this->actingAs($owner)->get($this->factoryUrl($this->a, "roles/{$foreignRole->id}/edit"))->assertNotFound();
        $this->actingAs($owner)->delete($this->factoryUrl($this->a, "roles/{$foreignRole->id}"))->assertNotFound();

        $this->assertTrue($foreignMember->fresh()->isActive());
        $this->assertNotNull($foreignRole->fresh());
    }

    public function test_cannot_assign_role_of_another_factory_via_validation(): void
    {
        $owner = $this->ownerOf($this->a);

        $this->actingAs($owner)->post($this->factoryUrl($this->a, 'members'), [
            'name' => 'Spy', 'email' => 'spy@example.com', 'roles' => [$this->roleOf($this->b, 'admin')->id],
        ])->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'spy@example.com']);
    }

    public function test_listings_only_show_current_factory_data(): void
    {
        $outsider = $this->memberOf($this->b, 'viewer', ['name' => 'Beta Only Person']);

        $this->actingAs($this->ownerOf($this->a))
            ->get($this->factoryUrl($this->a, 'members'))
            ->assertOk()
            ->assertDontSee('Beta Only Person')
            ->assertDontSee($outsider->email);
    }

    public function test_global_scope_filters_by_current_factory_and_fails_closed_without_context(): void
    {
        $context = app(TenantContext::class);

        $context->run($this->a, function () {
            $this->assertSame([$this->a->id], Role::query()->pluck('tenant_id')->unique()->values()->all());
            $this->assertSame([$this->a->id], Membership::query()->pluck('tenant_id')->unique()->values()->all());
        });

        // No context -> nothing (never "everything").
        $context->forget();
        $this->assertSame(0, Role::query()->count());
        $this->assertSame(0, Membership::query()->count());
        $this->assertGreaterThan(0, Role::withoutTenancy()->count());
    }

    public function test_creating_tenant_owned_model_fills_tenant_id_and_requires_context(): void
    {
        $role = $this->inTenant($this->a, fn () => Role::create(['key' => 'qc', 'name_ar' => 'جودة', 'name_en' => 'QC']));
        $this->assertSame($this->a->id, $role->tenant_id);

        $this->expectException(MissingTenantException::class);
        app(TenantContext::class)->forget();
        Role::create(['key' => 'orphan', 'name_ar' => 'x', 'name_en' => 'x']);
    }

    public function test_cannot_write_rows_for_another_factory_inside_a_context(): void
    {
        $this->expectException(MissingTenantException::class);

        $this->inTenant($this->a, fn () => TenantSetting::create(['tenant_id' => $this->b->id, 'key' => 'x', 'value' => 1]));
    }

    public function test_cannot_move_a_row_to_another_factory(): void
    {
        $this->expectException(MissingTenantException::class);

        $this->inTenant($this->a, function () {
            $role = Role::query()->where('key', 'viewer')->first();
            $role->tenant_id = $this->b->id;
            $role->save();
        });
    }

    public function test_suspended_membership_loses_access(): void
    {
        $user = $this->memberOf($this->a, 'admin', status: Membership::STATUS_SUSPENDED);

        $this->actingAs($user)->get($this->factoryUrl($this->a))->assertNotFound();
    }

    public function test_suspended_factory_is_blocked_for_its_members(): void
    {
        $owner = $this->ownerOf($this->a);
        $this->a->update(['status' => Tenant::STATUS_SUSPENDED]);

        $this->actingAs($owner)->get($this->factoryUrl($this->a))->assertForbidden();
    }

    public function test_session_tampering_with_current_tenant_does_not_grant_access(): void
    {
        $owner = $this->ownerOf($this->a);

        $this->actingAs($owner)
            ->withSession(['current_tenant_id' => $this->b->id])
            ->get('/')
            ->assertRedirect($this->factoryUrl($this->a));

        $this->actingAs($owner)
            ->withSession(['current_tenant_id' => $this->b->id])
            ->get($this->factoryUrl($this->b))
            ->assertNotFound();
    }

    public function test_user_in_two_factories_gets_permissions_per_factory(): void
    {
        $user = $this->memberOf($this->a, 'admin');
        $this->inTenant($this->b, function () use ($user) {
            $m = Membership::create(['user_id' => $user->id, 'status' => 'active', 'joined_at' => now()]);
            $m->syncRoles([Role::query()->where('key', 'viewer')->value('id')]);
        });

        $this->actingAs($user)->get($this->factoryUrl($this->a, 'members'))->assertOk();
        $this->actingAs($user)->get($this->factoryUrl($this->b, 'members'))->assertForbidden();
        $this->actingAs($user)->get($this->factoryUrl($this->b))->assertOk();

        // The session remembers the last factory used, the user record too.
        $this->assertSame($this->b->id, $user->fresh()->last_tenant_id);
        $this->actingAs($user)->get('/factories')->assertOk()->assertSee($this->a->name_ar)->assertSee($this->b->name_ar);
    }

    public function test_context_does_not_leak_between_requests(): void
    {
        $this->actingAs($this->ownerOf($this->a))->get($this->factoryUrl($this->a))->assertOk();

        $this->assertFalse(app(TenantContext::class)->check());
        $this->assertSame(0, Role::query()->count());
    }
}
