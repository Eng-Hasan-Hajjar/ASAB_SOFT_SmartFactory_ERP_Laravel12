<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Records created/updated/deleted events of a model in the audit trail.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            app(AuditLogger::class)->log($model->auditPrefix().'.created', $model, [], $model->attributesToAudit($model->getAttributes()));
        });

        static::updated(function (Model $model) {
            $changes = $model->attributesToAudit($model->getChanges());
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($model->attributesToAudit($model->getOriginal()), $changes);
            app(AuditLogger::class)->log($model->auditPrefix().'.updated', $model, $old, $changes);
        });

        static::deleted(function (Model $model) {
            app(AuditLogger::class)->log($model->auditPrefix().'.deleted', $model, $model->attributesToAudit($model->getAttributes()), []);
        });
    }

    public function auditPrefix(): string
    {
        return property_exists($this, 'auditName') ? $this->auditName : strtolower(class_basename($this));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function attributesToAudit(array $attributes): array
    {
        $exclude = array_merge(
            ['updated_at', 'created_at', 'remember_token', 'password'],
            $this->getHidden(),
            property_exists($this, 'auditExclude') ? $this->auditExclude : [],
        );

        return array_diff_key($attributes, array_flip($exclude));
    }
}
