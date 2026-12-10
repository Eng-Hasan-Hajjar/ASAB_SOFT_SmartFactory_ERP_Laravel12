<?php

namespace Tests\Feature\Tenancy;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Database-level guarantees (not only application checks).
 */
class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_composite_foreign_key_rejects_cross_factory_role_assignment(): void
    {
        $a = $this->createFactory();
        $b = $this->createFactory();
        $membershipInA = $this->membershipOf($a, $this->ownerOf($a));
        $roleInB = $this->roleOf($b, 'admin');

        $this->expectException(QueryException::class);

        // Even raw SQL bypassing Eloquent cannot link A's member to B's role.
        DB::table('membership_role')->insert([
            'tenant_id' => $a->id, 'membership_id' => $membershipInA->id, 'role_id' => $roleInB->id,
        ]);
    }

    public function test_composite_foreign_key_rejects_mismatched_tenant_column(): void
    {
        $a = $this->createFactory();
        $b = $this->createFactory();
        $membershipInA = $this->membershipOf($a, $this->ownerOf($a));
        $roleInB = $this->roleOf($b, 'admin');

        $this->expectException(QueryException::class);

        DB::table('membership_role')->insert([
            'tenant_id' => $b->id, 'membership_id' => $membershipInA->id, 'role_id' => $roleInB->id,
        ]);
    }

    public function test_user_can_only_have_one_membership_per_factory(): void
    {
        $a = $this->createFactory();
        $owner = $this->ownerOf($a);

        $this->expectException(QueryException::class);
        $this->inTenant($a, fn () => Membership::create(['user_id' => $owner->id, 'status' => 'active']));
    }

    public function test_role_keys_are_unique_per_factory_but_reusable_across_factories(): void
    {
        $a = $this->createFactory();
        $b = $this->createFactory();

        $this->assertSame('viewer', $this->roleOf($a, 'viewer')->key);
        $this->assertSame('viewer', $this->roleOf($b, 'viewer')->key);

        $this->expectException(QueryException::class);
        DB::table('roles')->insert(['tenant_id' => $a->id, 'key' => 'viewer', 'name_ar' => 'x', 'name_en' => 'x', 'is_system' => false]);
    }

    public function test_deleting_a_factory_cascades_to_its_memberships_roles_and_settings_only(): void
    {
        $a = $this->createFactory();
        $b = $this->createFactory();
        $ownerA = $this->ownerOf($a);

        $a->forceDelete();

        $this->assertSame(0, DB::table('memberships')->where('tenant_id', $a->id)->count());
        $this->assertSame(0, DB::table('roles')->where('tenant_id', $a->id)->count());
        $this->assertSame(0, DB::table('membership_role')->where('tenant_id', $a->id)->count());
        $this->assertGreaterThan(0, DB::table('roles')->where('tenant_id', $b->id)->count());
        // Users are global accounts and survive.
        $this->assertNotNull(User::find($ownerA->id));
        // Audit history survives (tenant reference nulled).
        $this->assertGreaterThan(0, DB::table('audit_logs')->whereNull('tenant_id')->where('event', 'tenant.deleted')->count());
    }

    public function test_provisioning_is_atomic(): void
    {
        $owner = User::factory()->create();
        $before = Tenant::withTrashed()->count();

        try {
            // name_ar null violates NOT NULL -> whole provisioning must roll back.
            $this->createFactory(['name_ar' => null], $owner);
            $this->fail('Expected failure');
        } catch (QueryException) {
        }

        $this->assertSame($before, Tenant::withTrashed()->count());
        $this->assertSame(0, Membership::withoutTenancy()->where('user_id', $owner->id)->count());
    }
}
