<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    /** Attributes never written to the audit trail. */
    public const REDACTED = ['password', 'remember_token', 'token', 'secret', 'api_key'];

    public function __construct(protected TenantContext $context) {}

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @param  array<string, mixed>  $meta
     */
    public function log(
        string $event,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        array $meta = [],
        ?int $tenantId = null,
        ?int $userId = null,
    ): AuditLog {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        $subjectTenant = $subject ? ($subject->getAttributes()['tenant_id'] ?? null) : null;
        $tenantId ??= $this->context->id() ?? ($subjectTenant !== null ? (int) $subjectTenant : null);

        return AuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => $userId ?? Auth::id(),
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => $this->clean($old) ?: null,
            'new_values' => $this->clean($new) ?: null,
            'meta' => $meta ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function clean(array $values): array
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::REDACTED, true)) {
                unset($values[$key]);
            } elseif ($value instanceof \DateTimeInterface) {
                $values[$key] = $value->format(DATE_ATOM);
            }
        }

        unset($values['updated_at'], $values['created_at']);

        return $values;
    }
}
