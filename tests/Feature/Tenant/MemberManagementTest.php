<?php

namespace Tests\Feature\Tenant;

use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MemberManagementTest extends TestCase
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

    public function test_inviting_a_new_person_creates_account_membership_and_sends_set_password_link(): void
    {
        Notification::fake();
        $manager = $this->roleOf($this->tenant, 'manager');

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'members'), [
            'name' => 'New Engineer', 'email' => 'Engineer@Example.com', 'job_title' => 'Process engineer', 'roles' => [$manager->id],
        ])->assertRedirect($this->factoryUrl($this->tenant, 'members'));

        $user = User::where('email', 'engineer@example.com')->firstOrFail();
        $membership = $this->membershipOf($this->tenant, $user);
        $this->assertSame('Process engineer', $membership->job_title);
        $this->assertSame([$manager->id], $membership->roles()->pluck('roles.id')->all());
        $this->assertSame($this->owner->id, $membership->invited_by);
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertTrue(AuditLog::where('event', 'membership.created')->where('tenant_id', $this->tenant->id)->exists());
    }

    public function test_inviting_an_existing_user_links_without_new_account_or_email(): void
    {
        Notification::fake();
        $existing = User::factory()->create();

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'members'), [
            'name' => 'Ignored', 'email' => $existing->email, 'roles' => [$this->roleOf($this->tenant, 'viewer')->id],
        ])->assertRedirect();

        $this->assertSame(1, User::where('email', $existing->email)->count());
        $this->assertTrue($existing->belongsToTenant($this->tenant));
        Notification::assertNothingSent();
    }

    public function test_cannot_invite_an_existing_member_twice(): void
    {
        $viewer = $this->memberOf($this->tenant, 'viewer');

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'members'), [
            'name' => 'x', 'email' => $viewer->email, 'roles' => [$this->roleOf($this->tenant, 'viewer')->id],
        ])->assertSessionHasErrors('email');
    }

    public function test_the_locked_owner_role_cannot_be_granted_through_the_ui(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'members'), [
            'name' => 'x', 'email' => 'x@example.com', 'roles' => [$this->roleOf($this->tenant, 'owner')->id],
        ])->assertSessionHasErrors('roles.0');
    }

    public function test_update_roles_and_job_title_is_audited(): void
    {
        $user = $this->memberOf($this->tenant, 'viewer');
        $member = $this->membershipOf($this->tenant, $user);
        $admin = $this->roleOf($this->tenant, 'admin');

        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "members/{$member->id}"), [
            'job_title' => 'Plant admin', 'roles' => [$admin->id],
        ])->assertRedirect();

        $member->refresh();
        $this->assertSame('Plant admin', $member->job_title);
        $this->assertSame([$admin->id], $member->roles()->pluck('roles.id')->all());
        $this->assertTrue(AuditLog::where('event', 'membership.roles_changed')->where('auditable_id', $member->id)->exists());
    }

    public function test_owner_keeps_owner_role_when_roles_are_edited(): void
    {
        $ownerMembership = $this->membershipOf($this->tenant, $this->owner);

        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "members/{$ownerMembership->id}"), ['roles' => []])->assertRedirect();

        $this->assertContains($this->roleOf($this->tenant, 'owner')->id, $ownerMembership->roles()->pluck('roles.id')->all());
    }

    public function test_suspend_and_reactivate(): void
    {
        $user = $this->memberOf($this->tenant, 'viewer');
        $member = $this->membershipOf($this->tenant, $user);

        $this->actingAs($this->owner)->patch($this->factoryUrl($this->tenant, "members/{$member->id}/suspend"))->assertRedirect();
        $this->assertSame(Membership::STATUS_SUSPENDED, $member->fresh()->status);
        $this->actingAs($user)->get($this->factoryUrl($this->tenant))->assertNotFound();

        $this->actingAs($this->owner)->patch($this->factoryUrl($this->tenant, "members/{$member->id}/activate"))->assertRedirect();
        $this->assertSame(Membership::STATUS_ACTIVE, $member->fresh()->status);
        $this->actingAs($user)->get($this->factoryUrl($this->tenant))->assertOk();
    }

    public function test_admin_cannot_suspend_edit_or_remove_the_owner(): void
    {
        $admin = $this->memberOf($this->tenant, 'admin');
        $ownerMembership = $this->membershipOf($this->tenant, $this->owner);

        $this->actingAs($admin)->patch($this->factoryUrl($this->tenant, "members/{$ownerMembership->id}/suspend"))->assertForbidden();
        $this->actingAs($admin)->put($this->factoryUrl($this->tenant, "members/{$ownerMembership->id}"), ['roles' => []])->assertForbidden();
        $this->actingAs($admin)->delete($this->factoryUrl($this->tenant, "members/{$ownerMembership->id}"))->assertForbidden();
        $this->assertTrue($ownerMembership->fresh()->isActive());
    }

    public function test_members_cannot_suspend_or_remove_themselves(): void
    {
        $admin = $this->memberOf($this->tenant, 'admin');
        $own = $this->membershipOf($this->tenant, $admin);

        $this->actingAs($admin)->patch($this->factoryUrl($this->tenant, "members/{$own->id}/suspend"))->assertForbidden();
        $this->actingAs($admin)->delete($this->factoryUrl($this->tenant, "members/{$own->id}"))->assertForbidden();
    }

    public function test_remove_member_keeps_the_user_account(): void
    {
        $user = $this->memberOf($this->tenant, 'viewer');
        $member = $this->membershipOf($this->tenant, $user);

        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "members/{$member->id}"))->assertRedirect();

        $this->assertNull(Membership::withoutTenancy()->find($member->id));
        $this->assertNotNull($user->fresh());
        $this->assertTrue(AuditLog::where('event', 'membership.deleted')->where('tenant_id', $this->tenant->id)->exists());
    }

    public function test_viewer_cannot_invite(): void
    {
        $viewer = $this->memberOf($this->tenant, 'viewer');

        $this->actingAs($viewer)->post($this->factoryUrl($this->tenant, 'members'), [
            'name' => 'x', 'email' => 'x@example.com', 'roles' => [$this->roleOf($this->tenant, 'viewer')->id],
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_search_and_status_filters(): void
    {
        $this->memberOf($this->tenant, 'viewer', ['name' => 'Findable Person']);
        $hidden = $this->memberOf($this->tenant, 'viewer', ['name' => 'Suspended Person'], Membership::STATUS_SUSPENDED);

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'members?q=Findable'))
            ->assertSee('Findable Person')->assertDontSee('Suspended Person');
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'members?status=suspended'))
            ->assertSee('Suspended Person')->assertDontSee('Findable Person');
    }
}
