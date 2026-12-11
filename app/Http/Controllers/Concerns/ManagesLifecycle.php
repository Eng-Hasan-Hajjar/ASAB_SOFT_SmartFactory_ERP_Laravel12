<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** Shared activate / archive (soft delete) / restore / history behaviour. */
trait ManagesLifecycle
{
    protected function toggleActive(Model $model): RedirectResponse
    {
        Gate::authorize('update', $model);
        $model->update(['is_active' => ! $model->is_active]);

        return back()->with('status', $model->is_active ? __('Activated.') : __('Deactivated.'));
    }

    protected function archive(Model $model, string $route, ?string $blockedReason = null): RedirectResponse
    {
        Gate::authorize('delete', $model);

        if ($blockedReason) {
            return back()->withErrors(['general' => $blockedReason]);
        }

        $model->delete();

        return redirect()->route($route)->with('status', __('Archived. You can restore it from the archived filter.'));
    }

    protected function restoreArchived(Model $model): RedirectResponse
    {
        Gate::authorize('restore', $model);
        $model->restore();

        return back()->with('status', __('Restored.'));
    }

    /** Audit history of a record (newest first). */
    protected function history(Model $model, int $limit = 30): Collection
    {
        return AuditLog::forTenant(app(TenantContext::class)->id())
            ->where('auditable_type', $model->getMorphClass())
            ->where('auditable_id', $model->getKey())
            ->with('user')->latest('id')->limit($limit)->get();
    }

    /** Common list filters: q (columns), state (active|inactive|archived). */
    protected function applyListFilters(Builder $query, Request $request, array $searchColumns, bool $hasActiveFlag = true): Builder
    {
        $q = trim((string) $request->query('q'));
        $state = $request->query('state');

        if ($q !== '') {
            $query->where(function (Builder $w) use ($q, $searchColumns) {
                foreach ($searchColumns as $column) {
                    $w->orWhere($column, 'like', '%'.$q.'%');
                }
            });
        }

        if ($state === 'archived') {
            $query->onlyTrashed();
        } elseif ($hasActiveFlag && $state === 'active') {
            $query->where('is_active', true);
        } elseif ($hasActiveFlag && $state === 'inactive') {
            $query->where('is_active', false);
        }

        return $query;
    }
}
