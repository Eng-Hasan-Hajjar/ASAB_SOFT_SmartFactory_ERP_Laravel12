<?php

namespace Tests\Feature\Auth;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Factory Founder',
            'email' => 'founder@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'factory_name_ar' => 'مصنع النسيج الأول',
            'factory_name_en' => 'First Textile Mill',
            'industry' => 'textiles',
            'terms' => '1',
        ], $overrides);
    }

    public function test_registration_screen_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('factory_name_ar', false);
    }

    public function test_signup_creates_user_factory_owner_membership_and_roles(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload())->assertRedirect('/verify-email');

        $user = User::where('email', 'founder@example.com')->firstOrFail();
        $tenant = Tenant::where('name_en', 'First Textile Mill')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('first-textile-mill', $tenant->slug);

        $membership = $this->membershipOf($tenant, $user);
        $this->assertTrue($membership->is_owner);
        $this->assertSame(Membership::STATUS_ACTIVE, $membership->status);
        // Phase 02: every role template is provisioned (was 4 in Phase 01).
        $this->assertSame(count(config('erp.role_templates')), $tenant->roles()->count());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_user_cannot_enter_factory_until_verified(): void
    {
        Notification::fake();
        $this->post('/register', $this->payload());
        $tenant = Tenant::firstOrFail();

        $this->get($this->factoryUrl($tenant))->assertRedirect('/verify-email');
    }

    public function test_validation_errors(): void
    {
        User::factory()->create(['email' => 'founder@example.com']);

        $this->post('/register', $this->payload(['password_confirmation' => 'nope', 'industry' => 'space', 'terms' => null]))
            ->assertSessionHasErrors(['email', 'password', 'industry', 'terms']);
        $this->assertSame(0, Tenant::count());
    }

    public function test_slug_is_made_unique(): void
    {
        Notification::fake();
        $this->createFactory(['name_en' => 'First Textile Mill']);

        $this->post('/register', $this->payload());

        $this->assertTrue(Tenant::where('slug', 'first-textile-mill-2')->exists());
    }

    public function test_registration_can_be_disabled(): void
    {
        config(['erp.allow_registration' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register', $this->payload())->assertNotFound();
        $this->assertSame(0, User::count());
    }
}
