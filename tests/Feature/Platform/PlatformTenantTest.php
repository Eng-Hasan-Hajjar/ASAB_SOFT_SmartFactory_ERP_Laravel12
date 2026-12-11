<?php

namespace Tests\Feature\Platform;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlatformTenantTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return tap(User::factory()->create(), fn ($u) => $u->forceFill(['is_platform_admin' => true])->save());
    }

    public function test_factory_owners_are_not_platform_operators(): void
    {
        $tenant = $this->createFactory();

        $this->actingAs($this->ownerOf($tenant))->get('/platform/tenants')->assertForbidden();
        $this->actingAs($this->ownerOf($tenant))->post('/platform/tenants', [])->assertForbidden();
    }

    public function test_platform_admin_lists_and_creates_factory_with_new_owner(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $this->createFactory(['name_en' => 'Existing Plant']);

        $this->actingAs($admin)->get('/platform/tenants')->assertOk()->assertSee('existing-plant');

        $this->actingAs($admin)->post('/platform/tenants', [
            'name_ar' => 'مصنع الأدوية', 'name_en' => 'Pharma Plant', 'industry' => 'pharma', 'country' => 'sy',
            'owner_name' => 'Dr. Owner', 'owner_email' => 'dr.owner@example.com',
        ])->assertRedirect('/platform/tenants');

        $tenant = Tenant::where('slug', 'pharma-plant')->firstOrFail();
        $owner = User::where('email', 'dr.owner@example.com')->firstOrFail();
        $this->assertSame('SY', $tenant->country);
        $this->assertTrue($this->membershipOf($tenant, $owner)->is_owner);
        Notification::assertSentTo($owner, ResetPassword::class);
        // Platform admin did not become a member.
        $this->assertFalse($admin->belongsToTenant($tenant));
    }

    public function test_platform_admin_can_suspend_and_reactivate_a_factory(): void
    {
        $admin = $this->admin();
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);

        // Phase 02: a reason is mandatory when suspending.
        $this->actingAs($admin)->patch("/platform/tenants/{$tenant->slug}/status", ['status' => 'suspended', 'reason' => 'Unpaid invoice'])->assertRedirect();
        $this->assertSame('suspended', $tenant->fresh()->status);
        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertForbidden();

        $this->actingAs($admin)->patch("/platform/tenants/{$tenant->slug}/status", ['status' => 'active'])->assertRedirect();
        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertOk();
    }

    public function test_platform_admin_edits_factory(): void
    {
        $admin = $this->admin();
        $tenant = $this->createFactory();

        $this->actingAs($admin)->get("/platform/tenants/{$tenant->slug}/edit")->assertOk();
        $this->actingAs($admin)->put("/platform/tenants/{$tenant->slug}", [
            'name_ar' => 'اسم جديد', 'name_en' => 'New Name', 'industry' => 'food',
        ])->assertRedirect();

        $this->assertSame('New Name', $tenant->fresh()->name_en);
    }

    public function test_platform_admin_cannot_enter_a_factory_without_membership(): void
    {
        $tenant = $this->createFactory();

        $this->actingAs($this->admin())->get($this->factoryUrl($tenant))->assertNotFound();
    }
}
