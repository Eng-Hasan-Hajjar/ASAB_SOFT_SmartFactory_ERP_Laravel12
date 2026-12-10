<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_response_no_enumeration(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHas('status')->assertSessionHasNoErrors();
        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_valid_token_and_email_becomes_verified(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $this->get('/reset-password/'.$n->token.'?email='.urlencode($user->email))->assertOk();

            $this->post('/reset-password', [
                'token' => $n->token, 'email' => $user->email,
                'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123',
            ])->assertRedirect('/login')->assertSessionHasNoErrors();

            return true;
        });

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecret123', $user->password));
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(AuditLog::where('event', 'auth.password_reset')->exists());
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => 'invalid', 'email' => $user->email,
            'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
