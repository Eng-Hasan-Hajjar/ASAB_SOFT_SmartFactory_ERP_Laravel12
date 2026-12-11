<?php

namespace App\Services;

use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free, per-factory document numbers (e.g. IN-2026-00001).
 * The sequence row is locked (SELECT ... FOR UPDATE) so concurrent
 * requests can never receive the same number.
 */
class DocumentSequence
{
    public function __construct(protected TenantContext $context) {}

    public function next(string $key, string $prefix, ?string $period = null, int $pad = 5): string
    {
        $tenantId = $this->context->id() ?? throw new \RuntimeException('No factory context for numbering.');
        $period ??= now()->format('Y');

        return DB::transaction(function () use ($tenantId, $key, $prefix, $period, $pad) {
            DB::table('document_sequences')->insertOrIgnore([
                'tenant_id' => $tenantId, 'key' => $key, 'period' => $period, 'next_number' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $row = DB::table('document_sequences')
                ->where(['tenant_id' => $tenantId, 'key' => $key, 'period' => $period])
                ->lockForUpdate()->first();

            DB::table('document_sequences')->where('id', $row->id)->update([
                'next_number' => $row->next_number + 1, 'updated_at' => now(),
            ]);

            return sprintf('%s-%s-%s', $prefix, $period, str_pad((string) $row->next_number, $pad, '0', STR_PAD_LEFT));
        });
    }
}
