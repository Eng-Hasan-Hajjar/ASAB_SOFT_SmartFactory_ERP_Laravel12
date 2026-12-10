<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_two_isolated_factories_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // second run must not duplicate

        $this->assertSame(2, Tenant::count());
        $alu = Tenant::where('slug', 'modern-aluminum')->firstOrFail();
        $food = Tenant::where('slug', 'united-foods')->firstOrFail();

        $aluOwner = User::where('email', 'owner@aluminum.test')->firstOrFail();
        $foodOwner = User::where('email', 'owner@foods.test')->firstOrFail();

        $this->actingAs($aluOwner)->get($this->factoryUrl($alu))->assertOk();
        $this->actingAs($aluOwner)->get($this->factoryUrl($food))->assertNotFound();
        $this->actingAs($foodOwner)->get($this->factoryUrl($food))->assertOk();
        $this->actingAs($foodOwner)->get($this->factoryUrl($alu))->assertNotFound();

        $consultant = User::where('email', 'consultant@asabsoft.test')->firstOrFail();
        $this->assertSame(2, Membership::withoutTenancy()->where('user_id', $consultant->id)->count());
        $this->assertTrue(User::where('email', 'platform@asabsoft.test')->value('is_platform_admin'));
    }

    public function test_demo_password_logs_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['email' => 'admin@aluminum.test', 'password' => env('ERP_DEMO_PASSWORD') ?: 'Demo@12345'])->assertRedirect('/');
        $this->assertAuthenticated();
    }
}
