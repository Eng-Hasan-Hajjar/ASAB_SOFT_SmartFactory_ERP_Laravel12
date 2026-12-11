<?php

namespace Tests\Feature\Phase02;

use App\Models\Correspondence;
use App\Models\Employee;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Phase02DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** PH02-07 — idempotent, isolated demo data that never touches existing passwords. */
class Phase02SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_is_idempotent_isolated_and_keeps_passwords(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'owner@aluminum.test')->firstOrFail();
        $owner->forceFill(['password' => 'ChangedByOwner#2026'])->save();

        $tables = ['org_units', 'positions', 'facility_nodes', 'employees', 'employment_contracts', 'shifts', 'attendance_records', 'leave_requests', 'correspondences', 'correspondence_assignments', 'users', 'memberships'];
        $before = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(Phase02DemoSeeder::class);

        $after = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);
        $this->assertSame($before->all(), $after->all());
        $this->assertTrue(Hash::check('ChangedByOwner#2026', $owner->fresh()->password));

        foreach (['org_units', 'employees', 'correspondences', 'attendance_records'] as $table) {
            $this->assertSame(2, DB::table($table)->distinct()->count('tenant_id'), $table);
        }
        $this->assertGreaterThan(0, Correspondence::withoutTenancy()->where('confidentiality', 'top_secret')->count());
        $this->assertNotNull(Employee::withoutTenancy()->where('employee_no', 'ALU-001')->value('user_id'));
    }

    public function test_demo_users_see_demo_data_according_to_their_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $alu = Tenant::where('slug', 'modern-aluminum')->firstOrFail();
        $foods = Tenant::where('slug', 'united-foods')->firstOrFail();
        $hr = User::where('email', 'hr@aluminum.test')->firstOrFail();
        $corr = User::where('email', 'corr@aluminum.test')->firstOrFail();

        $this->actingAs($hr)->get($this->factoryUrl($alu, 'employees'))->assertOk()->assertSee('ALU-001');
        $this->actingAs($hr)->get($this->factoryUrl($alu, 'correspondence'))->assertForbidden();
        $this->actingAs($hr)->get($this->factoryUrl($foods, 'employees'))->assertNotFound();

        $this->actingAs($corr)->get($this->factoryUrl($alu, 'correspondence'))->assertOk()
            ->assertSee('تقييم أداء مشرفي الإنتاج')          // confidential: officer has clearance
            ->assertDontSee('قرار مجلس الإدارة بشأن خطة التوسعة'); // top secret: not cleared
    }

    public function test_production_requires_a_strong_explicit_demo_password(): void
    {
        $this->app['env'] = 'production';

        config(['erp.demo.seed' => false, 'erp.demo.password' => 'A-much-Stronger-Pass-2026']);
        $this->assertFalse(Phase02DemoSeeder::demoAllowed());

        config(['erp.demo.seed' => true, 'erp.demo.password' => 'Demo@12345']);
        $this->assertFalse(Phase02DemoSeeder::demoAllowed());

        config(['erp.demo.password' => 'short']);
        $this->assertFalse(Phase02DemoSeeder::demoAllowed());

        config(['erp.demo.password' => 'A-much-Stronger-Pass-2026']);
        $this->assertTrue(Phase02DemoSeeder::demoAllowed());

        $this->app['env'] = 'testing';
        $this->assertTrue(Phase02DemoSeeder::demoAllowed());
    }
}
