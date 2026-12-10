<?php

namespace Tests\Feature\Tenant;

use App\Models\AuditLog;
use App\Services\TenantSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'name_ar' => 'مصنع معدّل', 'name_en' => 'Updated Factory', 'legal_name' => 'Updated LLC', 'industry' => 'plastics',
            'tax_number' => '123-456', 'commercial_register' => 'CR-9', 'email' => 'ops@example.com', 'phone' => '+963 11 222 3333',
            'address' => 'Industrial zone', 'country' => 'sy',
            'locale' => 'en', 'timezone' => 'Europe/Istanbul', 'currency' => 'TRY', 'date_format' => 'd/m/Y',
            'fiscal_year_start_month' => '7', 'week_start' => '1',
        ], $overrides);
    }

    public function test_defaults_are_used_until_changed(): void
    {
        $tenant = $this->createFactory();

        $this->assertSame('Asia/Damascus', app(TenantSettings::class)->get($tenant, 'timezone'));
        $this->actingAs($this->ownerOf($tenant))->get($this->factoryUrl($tenant, 'settings'))->assertOk()->assertSee('Asia/Damascus');
    }

    public function test_owner_updates_profile_and_preferences(): void
    {
        $tenant = $this->createFactory();

        $this->actingAs($this->ownerOf($tenant))->put($this->factoryUrl($tenant, 'settings'), $this->valid())
            ->assertRedirect($this->factoryUrl($tenant, 'settings'))->assertSessionHasNoErrors();

        $tenant->refresh();
        $this->assertSame('Updated Factory', $tenant->name_en);
        $this->assertSame('SY', $tenant->country);
        $all = app(TenantSettings::class)->all($tenant);
        $this->assertSame('Europe/Istanbul', $all['timezone']);
        $this->assertSame(7, $all['fiscal_year_start_month']);
        $this->assertSame('TRY', $all['currency']);

        $this->assertTrue(AuditLog::where('tenant_id', $tenant->id)->where('event', 'tenant.updated')->exists());
        $this->assertTrue(AuditLog::where('tenant_id', $tenant->id)->where('event', 'setting.created')->exists());
    }

    public function test_settings_are_isolated_per_factory(): void
    {
        $a = $this->createFactory();
        $b = $this->createFactory();

        $this->actingAs($this->ownerOf($a))->put($this->factoryUrl($a, 'settings'), $this->valid(['currency' => 'EUR']));

        $this->assertSame('EUR', app(TenantSettings::class)->get($a, 'currency'));
        $this->assertSame(config('erp.setting_defaults.currency'), app(TenantSettings::class)->get($b, 'currency'));
    }

    public function test_validation(): void
    {
        $tenant = $this->createFactory();

        $this->actingAs($this->ownerOf($tenant))->put($this->factoryUrl($tenant, 'settings'), $this->valid([
            'timezone' => 'Mars/Base', 'currency' => 'BTC', 'fiscal_year_start_month' => 13, 'email' => 'not-an-email', 'locale' => 'fr', 'phone' => '<script>',
        ]))->assertSessionHasErrors(['timezone', 'currency', 'fiscal_year_start_month', 'email', 'locale', 'phone']);
    }

    public function test_factory_default_locale_applies_to_users_without_a_preference(): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);
        $this->actingAs($owner)->put($this->factoryUrl($tenant, 'settings'), $this->valid(['locale' => 'en']));

        $owner->forceFill(['locale' => null])->save();

        $this->actingAs($owner)->get($this->factoryUrl($tenant))->assertSee('dir="ltr"', false)->assertSee('Dashboard');
    }
}
