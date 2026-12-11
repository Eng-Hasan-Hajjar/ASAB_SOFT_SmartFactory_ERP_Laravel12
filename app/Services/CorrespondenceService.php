<?php

namespace App\Services;

use App\Models\Correspondence;
use App\Models\CorrespondenceAction;
use App\Models\CorrespondenceAssignment;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Correspondence workflow:
 * draft → registered → assigned → received → in_progress → awaiting_reply
 * → replied → closed → archived (reopen: closed/archived → in_progress).
 * Every step writes an immutable timeline entry. Permission checks live in
 * CorrespondencePolicy::transition(); this service enforces the state rules.
 */
class CorrespondenceService
{
    public const PREFIXES = [
        'incoming' => 'IN', 'outgoing' => 'OUT', 'internal' => 'INT', 'circular' => 'CIR',
        'decision' => 'DEC', 'memo' => 'MEMO', 'official_request' => 'REQ', 'letter' => 'LET',
    ];

    /** action => [allowed from-statuses, to-status] */
    public const TRANSITIONS = [
        'register' => [['draft'], 'registered'],
        'assign' => [['registered', 'assigned', 'received', 'in_progress', 'awaiting_reply'], 'assigned'],
        'receive' => [['assigned'], 'received'],
        'start' => [['registered', 'received'], 'in_progress'],
        'await_reply' => [['received', 'in_progress'], 'awaiting_reply'],
        'reply' => [['registered', 'assigned', 'received', 'in_progress', 'awaiting_reply'], 'replied'],
        'close' => [['registered', 'assigned', 'received', 'in_progress', 'awaiting_reply', 'replied'], 'closed'],
        'archive' => [['closed'], 'archived'],
        'reopen' => [['closed', 'archived'], 'in_progress'],
    ];

    public function __construct(
        protected DocumentSequence $sequence,
        protected TenantContext $context,
        protected StaffDirectory $staff,
    ) {}

    public static function allows(string $action, string $status): bool
    {
        return isset(self::TRANSITIONS[$action]) && in_array($status, self::TRANSITIONS[$action][0], true);
    }

    public function create(array $data, User $by, bool $register = false): Correspondence
    {
        return DB::transaction(function () use ($data, $by, $register) {
            $data['reference_no'] = $this->sequence->next('correspondence.'.$data['type'], self::PREFIXES[$data['type']] ?? 'COR');
            $data['created_by'] = $by->id;
            $data['status'] = 'draft';

            $c = Correspondence::create($data);
            $this->log($c, 'created', null, 'draft', $by);

            if (! empty($data['parent_id'])) {
                $this->link($c, Correspondence::query()->findOrFail($data['parent_id']), $by, silent: true);
            }

            return $register ? $this->transition($c, 'register', $by) : $c;
        });
    }

    public function update(Correspondence $c, array $data, User $by): Correspondence
    {
        if (! in_array($c->status, ['draft', 'registered'], true)) {
            throw ValidationException::withMessages(['status' => __('Only draft or registered correspondence can be edited.')]);
        }

        unset($data['reference_no'], $data['status'], $data['created_by']);
        $c->update($data);
        $this->log($c, 'updated', $c->status, $c->status, $by);

        return $c;
    }

    public function transition(Correspondence $c, string $action, User $by, ?string $note = null): Correspondence
    {
        if (! self::allows($action, $c->status)) {
            throw ValidationException::withMessages(['status' => __('This action is not allowed in the current status.')]);
        }

        return DB::transaction(function () use ($c, $action, $by, $note) {
            $from = $c->status;
            $to = self::TRANSITIONS[$action][1];

            $c->status = $to;
            if ($to === 'closed') {
                $c->closed_at = now();
            }
            if ($to === 'archived') {
                $c->archived_at = now();
            }
            if ($action === 'reopen') {
                $c->closed_at = null;
                $c->archived_at = null;
            }
            if ($to === 'received' && ! $c->received_date) {
                $c->received_date = today();
            }
            $c->save();

            if ($action === 'receive') {
                $this->markReceived($c, $by);
            }
            if (in_array($to, ['replied', 'closed'], true)) {
                $c->assignments()->whereIn('status', ['pending', 'received'])->update(['status' => 'completed', 'completed_at' => now()]);
            }

            $this->log($c, $action, $from, $to, $by, $note);

            return $c;
        });
    }

    /** Assign (or re-assign) to a unit and/or an employee. */
    public function assign(Correspondence $c, ?int $orgUnitId, ?int $employeeId, ?string $instructions, ?string $dueDate, User $by, bool $replace = false): CorrespondenceAssignment
    {
        if (! $orgUnitId && ! $employeeId) {
            throw ValidationException::withMessages(['org_unit_id' => __('Choose a department or an employee.')]);
        }
        if (! self::allows('assign', $c->status)) {
            throw ValidationException::withMessages(['status' => __('This action is not allowed in the current status.')]);
        }

        return DB::transaction(function () use ($c, $orgUnitId, $employeeId, $instructions, $dueDate, $by, $replace) {
            if ($replace) {
                $c->assignments()->whereIn('status', ['pending', 'received'])->update(['status' => 'superseded']);
            }

            $assignment = $c->assignments()->create([
                'org_unit_id' => $orgUnitId, 'employee_id' => $employeeId, 'assigned_by' => $by->id,
                'instructions' => $instructions, 'due_date' => $dueDate, 'status' => 'pending',
            ]);

            $from = $c->status;
            $c->status = 'assigned';
            if ($dueDate && (! $c->due_date || $c->due_date->gt($dueDate))) {
                $c->due_date = $dueDate;
            }
            $c->save();

            $this->log($c, $replace ? 'reassigned' : 'assigned', $from, 'assigned', $by, $instructions, [
                'org_unit_id' => $orgUnitId, 'employee_id' => $employeeId, 'due_date' => $dueDate,
            ]);

            return $assignment;
        });
    }

    public function reply(Correspondence $c, string $body, User $by): Correspondence
    {
        if (! self::allows('reply', $c->status)) {
            throw ValidationException::withMessages(['status' => __('This action is not allowed in the current status.')]);
        }

        return DB::transaction(function () use ($c, $body, $by) {
            $from = $c->status;
            $c->update(['status' => 'replied']);
            $c->assignments()->whereIn('status', ['pending', 'received'])->update(['status' => 'completed', 'completed_at' => now()]);
            $this->log($c, 'reply', $from, 'replied', $by, $body);

            return $c;
        });
    }

    /** Follow-up note without changing the status. */
    public function note(Correspondence $c, string $body, User $by): void
    {
        $this->log($c, 'note', $c->status, $c->status, $by, $body);
    }

    public function link(Correspondence $a, Correspondence $b, User $by, bool $silent = false): void
    {
        if ($a->id === $b->id) {
            throw ValidationException::withMessages(['related_id' => __('A correspondence cannot be linked to itself.')]);
        }

        $tenant = $this->context->id();
        DB::table('correspondence_links')->insertOrIgnore([
            ['tenant_id' => $tenant, 'correspondence_id' => $a->id, 'related_id' => $b->id],
            ['tenant_id' => $tenant, 'correspondence_id' => $b->id, 'related_id' => $a->id],
        ]);

        if (! $silent) {
            $this->log($a, 'linked', $a->status, $a->status, $by, null, ['related_id' => $b->id]);
        }
    }

    protected function markReceived(Correspondence $c, User $by): void
    {
        $employee = $this->staff->employeeFor($by);
        $units = $this->staff->unitIdsFor($by);

        $assignment = $c->assignments()->where('status', 'pending')
            ->where(function ($q) use ($employee, $units) {
                $q->whereRaw('1 = 0');
                if ($employee) {
                    $q->orWhere('employee_id', $employee->id);
                }
                if ($units !== []) {
                    $q->orWhereIn('org_unit_id', $units);
                }
            })->first() ?? $c->assignments()->where('status', 'pending')->first();

        $assignment?->update(['status' => 'received', 'received_at' => now(), 'received_by' => $by->id]);
    }

    protected function log(Correspondence $c, string $action, ?string $from, ?string $to, User $by, ?string $body = null, array $meta = []): void
    {
        CorrespondenceAction::create([
            'correspondence_id' => $c->id, 'action' => $action, 'from_status' => $from, 'to_status' => $to,
            'user_id' => $by->id, 'body' => $body, 'meta' => $meta ?: null,
        ]);
    }
}
