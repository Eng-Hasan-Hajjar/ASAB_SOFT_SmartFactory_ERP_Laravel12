<?php

namespace Tests\Feature\Phase02;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Phase 02 screens in Arabic RTL and English LTR, grouped navigation, dark mode. */
class BilingualUiTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [['org-units'], ['org-units/chart'], ['positions'], ['job-titles'], ['facilities'], ['technical-documents'], ['employees'],
            ['contracts'], ['shifts'], ['roster'], ['attendance'], ['attendance/report'], ['leaves'], ['leaves/calendar'], ['leave-types'],
            ['leave-balances'], ['correspondence'], ['correspondence/create'], ['reports'], ['me']];
    }

    #[DataProvider('pages')]
    public function test_page_renders_in_both_languages(string $path): void
    {
        $tenant = $this->createFactory();
        $owner = $this->ownerOf($tenant);

        $this->actingAs($owner)->get($this->factoryUrl($tenant, $path))->assertOk()->assertSee('dir="rtl"', false)->assertSee('<main id="main"', false);

        $owner->forceFill(['locale' => 'en', 'theme' => 'dark'])->save();
        $this->actingAs($owner->fresh())->get($this->factoryUrl($tenant, $path))->assertOk()->assertSee('dir="ltr"', false)->assertSee('class="dark h-full"', false);
    }

    public function test_sidebar_has_the_nine_groups_for_an_owner(): void
    {
        $tenant = $this->createFactory();

        $html = $this->actingAs($this->ownerOf($tenant))->get($this->factoryUrl($tenant))->assertOk()->getContent();
        $this->assertSame(9, substr_count($html, 'data-test="nav-group"'));
        foreach (['الهيكل التنظيمي والتقني', 'الموارد البشرية', 'الحضور والورديات', 'الإجازات والعقود', 'المراسلات والأرشفة', 'التقارير', 'إدارة المستخدمين والصلاحيات', 'الإعدادات'] as $group) {
            $this->assertStringContainsString($group, $html);
        }
        $this->assertStringContainsString('غير متاح بعد', $html); // later phases listed as unavailable, not linked
    }

    public function test_viewer_sees_only_permitted_groups(): void
    {
        $tenant = $this->createFactory();
        $viewer = $this->memberOf($tenant, 'viewer');

        $this->actingAs($viewer)->get($this->factoryUrl($tenant))->assertOk()
            ->assertDontSee('الهيكل التنظيمي والتقني')->assertDontSee(url($this->factoryUrl($tenant, 'employees')));
    }

    public function test_dashboard_shows_real_operational_figures(): void
    {
        $tenant = $this->createFactory();
        $this->employeeIn($tenant);
        $this->employeeIn($tenant);

        $this->actingAs($this->ownerOf($tenant))->get($this->factoryUrl($tenant))
            ->assertSee('data-test="ops-stats"', false)->assertSeeInOrder(['2', 'الموظفون']);
    }
}
