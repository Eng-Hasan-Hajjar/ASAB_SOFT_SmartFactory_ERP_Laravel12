<?php

namespace App\Support;

use App\Tenancy\TenantContext;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules bound to the CURRENT factory, so a submitted id from
 * another factory fails validation (IDOR protection at input level).
 */
class TenantRule
{
    public static function exists(string $table, bool $activeOnly = false, bool $withArchived = false): Exists
    {
        $rule = (new Exists($table, 'id'))->where('tenant_id', app(TenantContext::class)->id());
        if (! $withArchived) {
            $rule->whereNull('deleted_at');
        }
        if ($activeOnly) {
            $rule->where('is_active', 1);
        }

        return $rule;
    }

    public static function unique(string $table, string $column, mixed $ignoreId = null): Unique
    {
        $rule = (new Unique($table, $column))->where('tenant_id', app(TenantContext::class)->id());

        return $ignoreId ? $rule->ignore($ignoreId) : $rule;
    }
}
