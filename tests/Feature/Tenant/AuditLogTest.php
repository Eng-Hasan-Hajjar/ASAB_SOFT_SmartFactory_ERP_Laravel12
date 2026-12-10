<?php

namespace Tests\Feature\Tenant;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_entries_are_immutable(): void
    {
        $log = AuditLog::create(['event' => 'test.event']);

        try {
            $log->update(['event' => 'tampered']);
            $this->fail('Update should be refused');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_sensitive_values_are_never_written(): void
    {
        $user = User::factory()->create();
        $user->update(['password' => 'AnotherSecret1', 'name' => 'Renamed']);

        $logs = AuditLog::where('auditable_type', $user->getMorphClass())->where('auditable_id', $user->id)->get();
        foreach ($logs as $log) {
            $this->assertArrayNotHasKey('password', $log->new_values ?? []);
            $this->assertArrayNotHasKey('remember_token', $log->new_values ?? []);
        }
        $this->assertSame('Renamed', $logs->firstWhere('event', 'user.updated')->new_values['name']);
    }

    public function test_audit_page_lists_only_current_factory_entries(): void
    {
        $a = $this->createFactory(['name_en' => 'Alpha']);
        $b = $this->createFactory(['name_en' => 'Beta']);
        AuditLog::create(['tenant_id' => $b->id, 'event' => 'secret.beta_event']);
        AuditLog::create(['tenant_id' => $a->id, 'event' => 'visible.alpha_event']);

        $this->actingAs($this->ownerOf($a))->get($this->factoryUrl($a, 'audit'))
            ->assertOk()
            ->assertSee('visible.alpha_event')
            ->assertDontSee('secret.beta_event');
    }

    public function test_audit_filters(): void
    {
        $a = $this->createFactory();
        AuditLog::create(['tenant_id' => $a->id, 'event' => 'role.created']);

        $this->actingAs($this->ownerOf($a))->get($this->factoryUrl($a, 'audit?event=role.'))
            ->assertOk()->assertSee('role.created')->assertDontSee('membership.created');
    }

    public function test_request_metadata_is_captured(): void
    {
        $a = $this->createFactory();
        $owner = $this->ownerOf($a);
        $role = $this->roleOf($a, 'viewer');

        $this->actingAs($owner)->withHeader('User-Agent', 'PHPUnit-Agent')
            ->put($this->factoryUrl($a, "roles/{$role->id}"), ['name_ar' => 'جديد', 'name_en' => 'New', 'permissions' => ['dashboard.view']]);

        $log = AuditLog::where('event', 'role.updated')->latest('id')->firstOrFail();
        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame($a->id, $log->tenant_id);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->assertSame('PHPUnit-Agent', $log->user_agent);
        $this->assertSame('New', $log->new_values['name_en']);
    }
}
