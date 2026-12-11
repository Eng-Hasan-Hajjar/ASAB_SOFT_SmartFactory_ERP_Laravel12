<?php

namespace App\Models\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * For self-referencing hierarchies (org units, facilities, positions,
 * employee→manager). Walks up from the proposed parent; if it reaches the
 * record itself, the change would create a cycle and is refused.
 * Enforced on every save, so no code path can bypass it.
 */
trait PreventsCycles
{
    abstract protected function cycleColumn(): string;

    public static function bootPreventsCycles(): void
    {
        static::saving(function ($model) {
            $column = $model->cycleColumn();
            $parentId = $model->getAttribute($column);

            if (! $model->isDirty($column) || $parentId === null) {
                return;
            }

            if ($model->exists && (int) $parentId === (int) $model->getKey()) {
                throw ValidationException::withMessages([$column => __('A record cannot be its own parent.')]);
            }

            if ($model->exists && in_array((int) $parentId, $model->descendantIds(), true)) {
                throw ValidationException::withMessages([$column => __('This change would create a circular relationship.')]);
            }
        });
    }

    /** All descendant ids (iterative, tenant-scoped, includes archived rows). @return list<int> */
    public function descendantIds(): array
    {
        $column = $this->cycleColumn();
        $found = [];
        $frontier = [(int) $this->getKey()];
        $guard = 0;

        while ($frontier !== [] && $guard++ < 1000) {
            $children = static::query()->withTrashed()->whereIn($column, $frontier)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $children = array_values(array_diff($children, $found));
            $found = array_merge($found, $children);
            $frontier = $children;
        }

        return $found;
    }

    /** Ancestors from the root down to the direct parent. */
    public function ancestors(): array
    {
        $column = $this->cycleColumn();
        $chain = [];
        $current = $this;
        $guard = 0;

        while ($current && $current->getAttribute($column) && $guard++ < 100) {
            $current = static::query()->withTrashed()->find($current->getAttribute($column));
            if ($current) {
                array_unshift($chain, $current);
            }
        }

        return $chain;
    }
}
