<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_renders_in_arabic_rtl_by_default(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('تسجيل الدخول');
    }

    public function test_user_logs_in_and_lands_on_their_factory(): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);

        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($owner);

        $this->get('/')->assertRedirect($this->factoryUrl($tenant));
        $this->assertNotNull($owner->fresh()->last_login_at);
        $this->assertTrue(AuditLog::where('event', 'auth.login')->where('user_id', $owner->id)->exists());
    }

    public function test_email_is_case_insensitive(): void
    {
        $user = User::factory()->create(['email' => 'mixed@example.com']);

        $this->post('/login', ['email' => 'MIXED@example.com', 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_and_audited(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('event', 'auth.failed')->exists());
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        // Even the correct password is refused while locked out.
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('ثانية', session('errors')->first('email'));
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);
        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertOk();

        $owner->forceFill(['is_active' => false])->save();

        $this->get($this->factoryUrl($tenant))->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('event', 'auth.logout')->where('user_id', $user->id)->exists());
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/');
    }

    public function test_user_without_factory_sees_no_factory_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('لا توجد مساحة عمل مصنع بعد');
    }
}
