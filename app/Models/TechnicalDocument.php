<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Technical instructions, SOPs, manuals, drawings, safety documents. */
class TechnicalDocument extends Model
{
    use Auditable, BelongsToTenant, HasAttachments, SoftDeletes;

    public const TYPES = ['sop', 'instruction', 'manual', 'drawing', 'safety', 'other'];

    public const STATUSES = ['draft', 'active', 'obsolete'];

    protected string $auditName = 'technical_document';

    /** @var list<string> */
    protected $auditExclude = ['body'];

    protected $fillable = ['facility_node_id', 'org_unit_id', 'owner_employee_id', 'doc_type', 'code', 'title', 'version', 'status', 'effective_date', 'review_date', 'body', 'created_by'];

    protected $attributes = ['status' => 'draft', 'version' => '1.0'];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'review_date' => 'date'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(FacilityNode::class, 'facility_node_id');
    }

    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'owner_employee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
