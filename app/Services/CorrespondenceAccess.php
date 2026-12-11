<?php

namespace App\Services;

use App\Models\Correspondence;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Who may SEE a correspondence. Applied identically to single records,
 * lists, search results, exports, timelines and attachment downloads.
 *
 *  normal / internal : correspondence.view
 *  confidential      : correspondence.view AND (correspondence.confidential_view
 *                      OR creator / responsible / assigned person
 *                      OR member/manager of the responsible or assigned unit)
 *  top_secret        : correspondence.view AND (correspondence.top_secret_view
 *                      OR creator / responsible / assigned PERSON only)
 *
 * Holding correspondence.view alone never reveals restricted items.
 */
class CorrespondenceAccess
{
    public function __construct(protected StaffDirectory $staff) {}

    public function canView(?User $user, Correspondence $c): bool
    {
        if (! $user || ! Gate::forUser($user)->allows('correspondence.view')) {
            return false;
        }

        return match ($c->confidentiality) {
            'confidential' => Gate::forUser($user)->allows('correspondence.confidential_view')
                || $this->isPersonallyInvolved($user, $c) || $this->isUnitInvolved($user, $c),
            'top_secret' => Gate::forUser($user)->allows('correspondence.top_secret_view')
                || $this->isPersonallyInvolved($user, $c),
            default => true,
        };
    }

    public function isPersonallyInvolved(User $user, Correspondence $c): bool
    {
        if ((int) $c->created_by === (int) $user->id) {
            return true;
        }

        $employee = $this->staff->employeeFor($user);
        if (! $employee) {
            return false;
        }

        return (int) $c->responsible_employee_id === (int) $employee->id
            || $c->assignments()->where('employee_id', $employee->id)->where('status', '!=', 'superseded')->exists();
    }

    public function isUnitInvolved(User $user, Correspondence $c): bool
    {
        $units = $this->staff->unitIdsFor($user);
        if ($units === []) {
            return false;
        }

        return in_array((int) $c->responsible_org_unit_id, $units, true)
            || $c->assignments()->whereIn('org_unit_id', $units)->where('status', '!=', 'superseded')->exists();
    }

    /** Restrict a query to what the user may see (lists, search, export). */
    public function scope(Builder $query, User $user): Builder
    {
        if (! Gate::forUser($user)->allows('correspondence.view')) {
            return $query->whereRaw('1 = 0');
        }

        $seeConfidential = Gate::forUser($user)->allows('correspondence.confidential_view');
        $seeTopSecret = Gate::forUser($user)->allows('correspondence.top_secret_view');
        $employee = $this->staff->employeeFor($user);
        $units = $this->staff->unitIdsFor($user);

        $personal = function (Builder $q) use ($user, $employee) {
            $q->where('created_by', $user->id);
            if ($employee) {
                $q->orWhere('responsible_employee_id', $employee->id)
                    ->orWhereHas('assignments', fn ($a) => $a->where('employee_id', $employee->id)->where('status', '!=', 'superseded'));
            }
        };

        return $query->where(function (Builder $q) use ($seeConfidential, $seeTopSecret, $personal, $units) {
            $q->whereIn('confidentiality', ['normal', 'internal']);

            $q->orWhere(function (Builder $c) use ($seeConfidential, $personal, $units) {
                $c->where('confidentiality', 'confidential');
                if (! $seeConfidential) {
                    $c->where(function (Builder $w) use ($personal, $units) {
                        $personal($w);
                        if ($units !== []) {
                            $w->orWhereIn('responsible_org_unit_id', $units)
                                ->orWhereHas('assignments', fn ($a) => $a->whereIn('org_unit_id', $units)->where('status', '!=', 'superseded'));
                        }
                    });
                }
            });

            $q->orWhere(function (Builder $t) use ($seeTopSecret, $personal) {
                $t->where('confidentiality', 'top_secret');
                if (! $seeTopSecret) {
                    $t->where(fn (Builder $w) => $personal($w));
                }
            });
        });
    }
}
