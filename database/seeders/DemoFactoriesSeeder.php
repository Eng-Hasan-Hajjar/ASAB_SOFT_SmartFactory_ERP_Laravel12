<?php

namespace Database\Seeders;

use App\Models\Membership;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Two independent demo factories used to demonstrate and test isolation.
 *
 * Password for every demo account: env ERP_DEMO_PASSWORD, else "Demo@12345".
 */
class DemoFactoriesSeeder extends Seeder
{
    public function run(TenantProvisioner $provisioner, TenantContext $context): void
    {
        $password = config('erp.demo.password') ?: 'Demo@12345';
        $user = fn (string $email, string $name, string $locale = 'ar') => User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password, 'locale' => $locale, 'theme' => 'system']
        )->forceFill(['email_verified_at' => now()]);

        $platform = $user('platform@asabsoft.test', 'مشغل منصة عصب سوفت');
        $platform->is_platform_admin = true;
        $platform->save();

        $factories = [
            [
                'tenant' => ['slug' => 'modern-aluminum', 'name_ar' => 'مصنع الألمنيوم الحديث', 'name_en' => 'Modern Aluminum Factory',
                    'industry' => 'aluminum', 'email' => 'info@modern-aluminum.test', 'phone' => '+963 11 000 0001', 'country' => 'SY',
                    'legal_name' => 'Modern Aluminum Industries LLC'],
                'settings' => ['locale' => 'ar', 'currency' => 'USD', 'timezone' => 'Asia/Damascus'],
                'owner' => ['owner@aluminum.test', 'أحمد المالكي'],
                'members' => [
                    ['admin@aluminum.test', 'سارة الإدارية', 'admin', 'مديرة النظام'],
                    ['manager@aluminum.test', 'خالد مدير الإنتاج', 'manager', 'مدير الإنتاج'],
                    ['viewer@aluminum.test', 'ليلى المراقبة', 'viewer', 'مراقبة جودة'],
                ],
            ],
            [
                'tenant' => ['slug' => 'united-foods', 'name_ar' => 'مصنع الأغذية المتحدة', 'name_en' => 'United Foods Factory',
                    'industry' => 'food', 'email' => 'info@united-foods.test', 'phone' => '+963 21 000 0002', 'country' => 'SY',
                    'legal_name' => 'United Foods Co.'],
                'settings' => ['locale' => 'en', 'currency' => 'SYP', 'timezone' => 'Asia/Damascus'],
                'owner' => ['owner@foods.test', 'Omar Haddad', 'en'],
                'members' => [
                    ['admin@foods.test', 'Rana Admin', 'admin', 'IT Administrator'],
                    ['viewer@foods.test', 'Yousef Viewer', 'viewer', 'Auditor'],
                ],
            ],
        ];

        foreach ($factories as $spec) {
            if (Tenant::query()->where('slug', $spec['tenant']['slug'])->exists()) {
                continue; // idempotent
            }

            $owner = $user($spec['owner'][0], $spec['owner'][1], $spec['owner'][2] ?? 'ar');
            $owner->save();
            $tenant = $provisioner->provision($spec['tenant'], $owner, $spec['settings']);

            $context->run($tenant, function () use ($spec, $user, $owner) {
                foreach ($spec['members'] as [$email, $name, $roleKey, $title]) {
                    $u = $user($email, $name, str_ends_with($email, 'foods.test') ? 'en' : 'ar');
                    $u->save();
                    $m = Membership::create(['user_id' => $u->id, 'status' => Membership::STATUS_ACTIVE, 'job_title' => $title, 'invited_by' => $owner->id, 'joined_at' => now()]);
                    $m->syncRoles([Role::query()->where('key', $roleKey)->value('id')]);
                }
            });
        }

        // A consultant who works for BOTH factories (to demo the factory switcher):
        // manager in Aluminum, viewer in Foods.
        $consultant = $user('consultant@asabsoft.test', 'Nour Consultant', 'en');
        $consultant->save();
        foreach (['modern-aluminum' => 'manager', 'united-foods' => 'viewer'] as $slug => $roleKey) {
            $tenant = Tenant::query()->where('slug', $slug)->first();
            $context->run($tenant, function () use ($consultant, $roleKey) {
                $m = Membership::query()->firstOrCreate(['user_id' => $consultant->id], ['status' => Membership::STATUS_ACTIVE, 'job_title' => 'Consultant', 'joined_at' => now()]);
                $m->syncRoles([Role::query()->where('key', $roleKey)->value('id')]);
            });
        }
    }
}
