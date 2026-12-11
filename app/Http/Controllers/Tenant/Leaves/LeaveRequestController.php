<?php

namespace App\Http\Controllers\Tenant\Leaves;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveService;
use App\Services\StaffDirectory;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function __construct(protected LeaveService $leaves, protected StaffDirectory $staff) {}

    /**
     * leaves.view → every request; otherwise the user's own requests plus
     * those of employees they manage (department managers).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->can('leaves.view') || $user->can('leaves.request') || $user->can('leaves.approve'), 403);

        $query = LeaveRequest::query()->with(['employee.orgUnit', 'leaveType', 'requester', 'decider']);
        if (! $user->can('leaves.view')) {
            $query->whereIn('employee_id', $this->visibleEmployeeIds($request));
        }

        $requests = $query
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('leave_type_id'), fn ($q) => $q->where('leave_type_id', $request->integer('leave_type_id')))
            ->when($request->query('period') === 'current', fn ($q) => $q->whereDate('start_date', '<=', today()->toDateString())->whereDate('end_date', '>=', today()->toDateString()))
            ->when($request->query('period') === 'upcoming', fn ($q) => $q->whereDate('start_date', '>', today()->toDateString()))
            ->latest('start_date')->paginate(25)->withQueryString();

        return view('tenant.leaves.index', [
            'requests' => $requests,
            'types' => LeaveType::query()->orderBy('id')->get(),
            'me' => $this->staff->employeeFor($user),
        ]);
    }

    public function calendar(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->can('leaves.view') || $user->can('leaves.approve') || $user->can('leaves.request'), 403);

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? Carbon::parse($request->query('month').'-01') : today()->startOfMonth();
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $query = LeaveRequest::query()->with(['employee', 'leaveType'])->whereIn('status', [LeaveRequest::APPROVED, LeaveRequest::PENDING])
            ->whereDate('start_date', '<=', $to->toDateString())->whereDate('end_date', '>=', $from->toDateString());
        if (! $user->can('leaves.view')) {
            $query->whereIn('employee_id', $this->visibleEmployeeIds($request));
        }

        $byDay = [];
        foreach ($query->get() as $leave) {
            for ($d = $leave->start_date->copy()->max($from); $d->lte($leave->end_date) && $d->lte($to); $d->addDay()) {
                $byDay[$d->toDateString()][] = $leave;
            }
        }

        return view('tenant.leaves.calendar', ['month' => $month, 'byDay' => $byDay]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LeaveRequest::class);
        $me = $this->staff->employeeFor($request->user());
        $canOthers = $request->user()->can('leaves.manage');
        abort_unless($me || $canOthers, 403, __('Your account is not linked to an employee record.'));

        return view('tenant.leaves.form', [
            'me' => $me,
            'employees' => $canOthers ? Employee::query()->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']) : collect(),
            'types' => LeaveType::query()->where('is_active', true)->orderBy('id')->get(),
            'balances' => $me ? $me->leaveBalances()->with('leaveType')->where('year', today()->year)->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', LeaveRequest::class);
        $user = $request->user();

        $data = $request->validate([
            'employee_id' => ['nullable', 'integer', TenantRule::exists('employees')],
            'leave_type_id' => ['required', 'integer', TenantRule::exists('leave_types', activeOnly: true)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $me = $this->staff->employeeFor($user);
        $employeeId = $data['employee_id'] ?? $me?->id;

        // Requesting for someone else requires leaves.manage.
        if (! $employeeId || ($employeeId !== $me?->id && ! $user->can('leaves.manage'))) {
            abort(403);
        }

        $this->leaves->request(
            Employee::query()->findOrFail($employeeId), LeaveType::query()->findOrFail($data['leave_type_id']),
            Carbon::parse($data['start_date']), Carbon::parse($data['end_date']), $data['reason'] ?? null, $user,
        );

        return redirect()->route('tenant.leaves.index')->with('status', __('Leave request submitted.'));
    }

    public function show(LeaveRequest $leaveRequest): View
    {
        Gate::authorize('view', $leaveRequest);
        $leaveRequest->load(['employee.orgUnit', 'leaveType', 'requester', 'decider', 'actions.user']);
        $balance = $leaveRequest->leaveType->requires_balance
            ? $this->leaves->balanceFor($leaveRequest->employee, $leaveRequest->leaveType, $leaveRequest->start_date->year) : null;

        return view('tenant.leaves.show', ['leave' => $leaveRequest, 'balance' => $balance]);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('decide', $leaveRequest);
        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:500']]);
        $this->leaves->approve($leaveRequest, $request->user(), $data['decision_note'] ?? null);

        return back()->with('status', __('Leave approved.'));
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('decide', $leaveRequest);
        $data = $request->validate(['decision_note' => ['required', 'string', 'max:500']]);
        $this->leaves->reject($leaveRequest, $request->user(), $data['decision_note']);

        return back()->with('status', __('Leave rejected.'));
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('cancel', $leaveRequest);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->leaves->cancel($leaveRequest, $request->user(), $data['note'] ?? null);

        return back()->with('status', __('Leave cancelled.'));
    }

    /** @return list<int> */
    protected function visibleEmployeeIds(Request $request): array
    {
        $user = $request->user();
        $me = $this->staff->employeeFor($user);
        $ids = $me ? [$me->id] : [];

        if ($user->can('leaves.approve') && $me) {
            $ids = array_merge($ids, $me->subordinateIds());
            $units = $this->staff->managedUnitIds($user);
            if ($units !== []) {
                $ids = array_merge($ids, Employee::query()->whereIn('org_unit_id', $units)->pluck('id')->all());
            }
        }

        return array_values(array_unique($ids));
    }
}
