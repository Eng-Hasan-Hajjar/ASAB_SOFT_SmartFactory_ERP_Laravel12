<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Every literal __('...') string used in app/ and views has an Arabic translation.
 */
class TranslationCoverageTest extends TestCase
{
    public function test_all_ui_strings_are_translated_to_arabic(): void
    {
        $ar = json_decode(file_get_contents(lang_path('ar.json')), true);
        $missing = [];

        foreach ([app_path(), resource_path('views')] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
            foreach ($files as $file) {
                if (! str_ends_with($file, '.php')) {
                    continue;
                }
                preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $m);
                foreach ($m[1] as $key) {
                    $key = stripslashes($key);
                    if (preg_match('/^[a-z_.]+\.$/', $key)) {
                        continue; // dynamic key prefix such as 'industry.'.$value
                    }
                    if (preg_match('/^[a-z_]+\.[a-z_.]+$/', $key)) {
                        if (__($key, [], 'ar') === $key) {
                            $missing[] = $key;
                        }

                        continue;
                    }
                    if (! array_key_exists($key, $ar)) {
                        $missing[] = $key;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Untranslated strings found');
    }

    public function test_audit_event_labels_exist_in_both_languages(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (['auth.login', 'auth.failed', 'tenant.created', 'membership.roles_changed', 'role.permissions_changed', 'setting.updated', 'user.updated'] as $event) {
                $this->assertNotSame('audit.'.$event, __('audit.'.$event, [], $locale));
            }
        }
    }
}
