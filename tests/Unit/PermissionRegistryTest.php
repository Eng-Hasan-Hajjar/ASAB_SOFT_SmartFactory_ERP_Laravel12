<?php

namespace Tests\Unit;

use App\Services\PermissionRegistry;
use Tests\TestCase;

class PermissionRegistryTest extends TestCase
{
    public function test_catalog_keys_are_unique_and_well_formed(): void
    {
        $all = app(PermissionRegistry::class)->all();

        $this->assertSame(count($all), count(array_unique($all)));
        foreach ($all as $key) {
            $this->assertMatchesRegularExpression('/^[a-z_]+\.[a-z_]+$/', $key);
        }
    }

    public function test_wildcard_expands_and_unknown_keys_are_dropped(): void
    {
        $registry = app(PermissionRegistry::class);

        $this->assertSame($registry->all(), $registry->expand(['*']));
        $this->assertSame(['members.view'], $registry->expand(['members.view', 'nope.nope']));
        $this->assertFalse($registry->has('nope.nope'));
    }

    public function test_every_permission_and_group_has_arabic_and_english_labels(): void
    {
        $registry = app(PermissionRegistry::class);

        foreach (['ar', 'en'] as $locale) {
            foreach ($registry->grouped() as $group => $keys) {
                $this->assertNotSame('permission_groups.'.$group, __('permission_groups.'.$group, [], $locale));
                foreach ($keys as $key) {
                    $this->assertNotSame('permissions.'.$key, __('permissions.'.$key, [], $locale), "$locale:$key");
                }
            }
        }
    }

    public function test_every_role_template_references_known_permissions(): void
    {
        $registry = app(PermissionRegistry::class);

        foreach (config('erp.role_templates') as $template) {
            foreach ($template['permissions'] as $p) {
                $this->assertTrue(in_array($p, ['*', '*-sensitive'], true) || $registry->has($p), $p);
            }
        }
    }
}
