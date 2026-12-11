<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Correspondence extends Model
{
    use Auditable, BelongsToTenant, HasAttachments, HasFactory, SoftDeletes;

    public const TYPES = ['incoming', 'outgoing', 'internal', 'circular', 'decision', 'memo', 'official_request', 'letter'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /** Ordered from least to most restricted. */
    public const LEVELS = ['normal', 'internal', 'confidential', 'top_secret'];

    public const STATUSES = ['draft', 'registered', 'assigned', 'received', 'in_progress', 'awaiting_reply', 'replied', 'closed', 'archived'];

    /** Statuses after which a correspondence is no longer "open". */
    public const FINISHED = ['replied', 'closed', 'archived'];

    protected string $auditName = 'correspondence';

    /**
     * Content is deliberately NOT copied into the general audit log (whose
     * viewers may lack clearance); the access-controlled timeline keeps it.
     *
     * @var list<string>
     */
    protected $auditExclude = ['title', 'subject', 'body', 'notes', 'keywords', 'sender_name', 'recipient_name', 'external_reference'];

    protected $fillable = [
        'reference_no', 'type', 'title', 'subject', 'body', 'sender_name', 'sender_org_unit_id', 'recipient_name',
        'recipient_org_unit_id', 'responsible_org_unit_id', 'responsible_employee_id', 'correspondence_date',
        'received_date', 'due_date', 'priority', 'confidentiality', 'status', 'keywords', 'notes',
        'external_reference', 'parent_id', 'created_by', 'closed_at', 'archived_at',
    ];

    protected $attributes = ['status' => 'draft', 'priority' => 'normal', 'confidentiality' => 'normal'];

    protected function casts(): array
    {
        return ['correspondence_date' => 'date', 'received_date' => 'date', 'due_date' => 'date', 'closed_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    public function isRestricted(): bool
    {
        return in_array($this->confidentiality, ['confidential', 'top_secret'], true);
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null && $this->due_date->lt(today()) && ! in_array($this->status, self::FINISHED, true);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotNull('due_date')->whereDate('due_date', '<', today()->toDateString())
            ->whereNotIn('status', self::FINISHED);
    }

    public function senderUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'sender_org_unit_id');
    }

    public function recipientUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'recipient_org_unit_id');
    }

    public function responsibleUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'responsible_org_unit_id');
    }

    public function responsibleEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'responsible_employee_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CorrespondenceAssignment::class)->latest('id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(CorrespondenceAction::class)->orderBy('id');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'correspondence_links', 'correspondence_id', 'related_id')->withPivot('tenant_id');
    }
}
