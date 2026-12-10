<?php

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bilingual RTL/LTR shell, theme preference, error pages, security headers.
 */
class InterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_language_and_direction(): void
    {
        $this->get('/login')->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false);

        $this->from('/login')->post('/locale/en')->assertRedirect('/login');
        $this->get('/login')->assertSee('lang="en"', false)->assertSee('dir="ltr"', false)->assertSee('Sign in');
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->post('/locale/xx')->assertNotFound();
    }

    public function test_user_language_preference_is_persisted(): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);

        $this->actingAs($owner)->post('/locale/en');
        $this->assertSame('en', $owner->fresh()->locale);
        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertSee('dir="ltr"', false)->assertSee('Dashboard');
    }

    public function test_theme_preference_is_saved_and_rendered_server_side(): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);

        $this->actingAs($owner)->postJson('/theme', ['theme' => 'dark'])->assertNoContent();
        $this->assertSame('dark', $owner->fresh()->theme);

        $this->actingAs($owner->fresh())->get($this->factoryUrl($tenant))->assertSee('class="dark h-full"', false);
        $this->actingAs($owner)->postJson('/theme', ['theme' => 'neon'])->assertUnprocessable();
    }

    public function test_guest_theme_uses_cookie(): void
    {
        $this->withUnencryptedCookie('theme', 'dark')->get('/login')->assertSee('class="dark h-full"', false);
    }

    public function test_custom_error_pages_are_bilingual(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee('الصفحة غير موجودة');

        $this->withSession(['locale' => 'en']);
        $tenant = $this->createFactory();
        $viewer = $this->memberOf($tenant, 'viewer', ['locale' => 'en']);
        $this->actingAs($viewer)->get($this->factoryUrl($tenant, 'members'))->assertForbidden()->assertSee('Access denied');
    }

    public function test_csrf_protection_is_part_of_the_web_stack(): void
    {
        // Laravel disables CSRF verification while running unit tests, so
        // assert the middleware is wired and every form carries a token.
        $web = app(Kernel::class)->getMiddlewareGroups()['web'];
        $this->assertContains(ValidateCsrfToken::class, $web);

        $this->get('/login')->assertSee('name="_token"', false);
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_health_endpoint(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_main_pages_have_accessibility_landmarks(): void
    {
        $tenant = $this->createFactory();

        $this->actingAs($this->ownerOf($tenant))->get($this->factoryUrl($tenant))
            ->assertSee('<main id="main"', false)
            ->assertSee('href="#main"', false)
            ->assertSee('aria-current="page"', false);
    }
}
