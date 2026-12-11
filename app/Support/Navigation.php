<?php

namespace App\Support;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;

/**
 * Sidebar structure (9 groups). An item is shown when the user holds any of
 * its abilities. If the factory's licence lacks the item's module the item is
 * shown LOCKED (no link) — the server refuses those routes anyway.
 */
class Navigation
{
    /** @return list<array{label: string, items: list<array>}> */
    public static function groups(?Tenant $tenant, ?User $user): array
    {
        if (! $tenant || ! $user) {
            return [];
        }

        $groups = [
            ['label' => __('nav.dashboard'), 'items' => [
                ['tenant.dashboard', 'tenant.dashboard', 'home', __('Dashboard'), ['dashboard.view'], null],
                ['tenant.me', 'tenant.me', 'user', __('My workspace'), null, null],
            ]],
            ['label' => __('nav.organization'), 'items' => [
                ['tenant.org-units.index', 'tenant.org-units.index|tenant.org-units.create|tenant.org-units.show|tenant.org-units.edit', 'building', __('Departments & units'), ['organization.view'], 'organization'],
                ['tenant.org-units.chart', 'tenant.org-units.chart', 'chart', __('Organizational chart'), ['organization.view'], 'organization'],
                ['tenant.positions.index', 'tenant.positions.*', 'briefcase', __('Positions'), ['organization.view'], 'organization'],
                ['tenant.job-titles.index', 'tenant.job-titles.*', 'tag', __('Job titles'), ['organization.view'], 'organization'],
                ['tenant.facilities.index', 'tenant.facilities.*', 'factory', __('Technical structure'), ['technical.view'], 'organization'],
                ['tenant.technical-documents.index', 'tenant.technical-documents.*', 'document', __('Technical documents & SOPs'), ['technical.view'], 'organization'],
            ]],
            ['label' => __('nav.hr'), 'items' => [
                ['tenant.employees.index', 'tenant.employees.*', 'users', __('Employees'), ['employees.view'], 'hr'],
            ]],
            ['label' => __('nav.attendance'), 'items' => [
                ['tenant.attendance.index', 'tenant.attendance.index|tenant.attendance.correct', 'clock', __('Attendance'), ['attendance.view'], 'attendance'],
                ['tenant.roster', 'tenant.roster', 'calendar', __('Shift roster'), ['shifts.view'], 'attendance'],
                ['tenant.shifts.index', 'tenant.shifts.*', 'clock', __('Shifts'), ['shifts.view'], 'attendance'],
            ]],
            ['label' => __('nav.leaves'), 'items' => [
                ['tenant.leaves.index', 'tenant.leaves.index|tenant.leaves.show|tenant.leaves.create', 'sun', __('Leave requests'), ['leaves.view', 'leaves.request', 'leaves.approve'], 'leaves'],
                ['tenant.leaves.calendar', 'tenant.leaves.calendar', 'calendar', __('Leave calendar'), ['leaves.view', 'leaves.request', 'leaves.approve'], 'leaves'],
                ['tenant.leave-balances.index', 'tenant.leave-balances.*', 'scale', __('Leave balances'), ['leaves.manage'], 'leaves'],
                ['tenant.leave-types.index', 'tenant.leave-types.*', 'tag', __('Leave types'), ['leaves.manage'], 'leaves'],
                ['tenant.contracts.index', 'tenant.contracts.*', 'document', __('Contracts'), ['contracts.view'], 'hr'],
            ]],
            ['label' => __('nav.correspondence'), 'items' => [
                ['tenant.correspondence.index', 'tenant.correspondence.*', 'mail', __('Correspondence'), ['correspondence.view'], 'correspondence'],
            ]],
            ['label' => __('nav.reports'), 'items' => [
                ['tenant.reports.index', 'tenant.reports.*', 'chart', __('Reports'), ['employees.view', 'attendance.view', 'correspondence.view', 'audit.view'], null],
            ]],
            ['label' => __('nav.users'), 'items' => [
                ['tenant.members.index', 'tenant.members.*', 'users', __('Members'), ['members.view'], null],
                ['tenant.roles.index', 'tenant.roles.*', 'shield', __('Roles & permissions'), ['roles.view'], null],
                ['tenant.audit.index', 'tenant.audit.*', 'clipboard', __('Audit log'), ['audit.view'], null],
            ]],
            ['label' => __('nav.settings'), 'items' => [
                ['tenant.settings.edit', 'tenant.settings.*', 'cog', __('Factory settings'), ['settings.view'], null],
            ]],
        ];

        $result = [];
        foreach ($groups as $group) {
            $items = [];
            foreach ($group['items'] as [$route, $match, $icon, $label, $abilities, $module]) {
                $licensed = $module === null || $tenant->hasModule($module);
                // Ability check bypasses the module gate so locked items can still be shown as such.
                $allowed = $abilities === null || collect($abilities)->contains(fn ($a) => $licensed ? Gate::forUser($user)->allows($a) : self::wouldHave($user, $a));
                if (! $allowed) {
                    continue;
                }
                $items[] = [
                    'route' => $route, 'icon' => $icon, 'label' => $label, 'licensed' => $licensed,
                    'active' => collect(explode('|', $match))->contains(fn ($m) => request()->routeIs($m)),
                ];
            }
            if ($items !== []) {
                $result[] = ['label' => $group['label'], 'items' => $items];
            }
        }

        return $result;
    }

    /** Modules of later phases — shown disabled, never linked. */
    public static function upcoming(): array
    {
        return collect(config('erp.roadmap'))->map(fn ($m) => ['label' => __($m['key']), 'phase' => $m['phase'], 'code' => $m['code']])->all();
    }

    protected static function wouldHave(User $user, string $ability): bool
    {
        $membership = app(TenantContext::class)->membershipFor($user);

        return (bool) $membership?->hasPermission($ability);
    }
}
