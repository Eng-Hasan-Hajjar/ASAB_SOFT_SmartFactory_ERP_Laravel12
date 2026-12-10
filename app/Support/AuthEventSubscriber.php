<?php

namespace App\Support;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Events\Dispatcher;

/**
 * Writes authentication activity to the audit trail (platform level,
 * tenant_id = null) and maintains login bookkeeping.
 */
class AuthEventSubscriber
{
    public function __construct(protected AuditLogger $audit) {}

    public function onLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
        $this->audit->log('auth.login', null, [], [], ['remember' => $event->remember], tenantId: null, userId: $event->user->getAuthIdentifier());
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user) {
            $this->audit->log('auth.logout', null, [], [], [], tenantId: null, userId: $event->user->getAuthIdentifier());
        }
    }

    public function onFailed(Failed $event): void
    {
        $this->audit->log('auth.failed', null, [], [], [
            'email' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 190),
        ], tenantId: null, userId: $event->user?->getAuthIdentifier());
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        // The reset link proved control of the mailbox.
        if ($event->user instanceof User && ! $event->user->hasVerifiedEmail()) {
            $event->user->markEmailAsVerified();
        }
        $this->audit->log('auth.password_reset', null, [], [], [], tenantId: null, userId: $event->user->getAuthIdentifier());
    }

    public function onRegistered(Registered $event): void
    {
        $this->audit->log('auth.registered', null, [], [], [], tenantId: null, userId: $event->user->getAuthIdentifier());
    }

    public function onVerified(Verified $event): void
    {
        $this->audit->log('auth.email_verified', null, [], [], [], tenantId: null, userId: $event->user->getAuthIdentifier());
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Failed::class => 'onFailed',
            PasswordReset::class => 'onPasswordReset',
            Registered::class => 'onRegistered',
            Verified::class => 'onVerified',
        ];
    }
}
