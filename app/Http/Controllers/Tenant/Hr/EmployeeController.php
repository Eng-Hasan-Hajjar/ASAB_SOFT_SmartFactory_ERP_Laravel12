<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\EmployeeRequest;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\FacilityNode;
use App\Models\JobTitle;
use App\Models\Membership;
use App\Models\OrgUnit;
use App\Models\Position;
use App\Models\Role;
use App\Models\Shift;
use App\Services\AttachmentService;
use App\Services\AuditLogger;
use App\Services\MemberInviter;
use App\Support\TenantRule;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    use ManagesLifecycle;

    public function __construct(protected TenantContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Employee::class);

        $query = Employee::query()->with(['orgUnit', 'position', 'jobTitle', 'user'])
            ->when($request->filled('org_unit_id'), fn ($q) => $q->where('org_unit_id', $request->integer('org_unit_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('employment_type'), fn ($q) => $q->where('employment_type', $request->query('employment_type')));
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'employee_no', 'email', 'phone'], hasActiveFlag: false);

        return view('tenant.hr.employees.index', [
            'employees' => $query->orderBy('employee_no')->paginate(25)->withQueryString(),
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Employee::class);

        return view('tenant.hr.employees.form', ['employee' => new Employee(['hire_date' => today()]), ...$this->options()]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('photo');
        $employee = Employee::create($data);
        $this->savePhoto($request, $employee);

        return redirect()->route('tenant.employees.show', ['employee' => $employee])->with('status', __('Employee saved.'));
    }

    public function show(Request $request, Employee $employee): View
    {
        Gate::authorize('view', $employee);
        $user = $request->user();
        $employee->load(['orgUnit', 'position', 'jobTitle', 'manager', 'facility', 'shift', 'user', 'subordinates']);

        return view('tenant.hr.employees.show', [
            'employee' => $employee,
            'canSalary' => $user->can('viewSalary', $employee),
            'canContracts' => $user->can('viewContracts', $employee),
            'canDocuments' => $user->can('documents', $employee),
            'contracts' => $user->can('viewContracts', $employee) ? $employee->contracts()->get() : collect(),
            'components' => $user->can('viewSalary', $employee) ? $employee->salaryComponents()->latest('effective_from')->get() : collect(),
            'documents' => $user->can('documents', $employee) ? $employee->attachments()->with('uploader')->get() : collect(),
            'assignments' => $employee->shiftAssignments()->with('shift')->limit(10)->get(),
            'attendance' => AttendanceRecord::query()->where('employee_id', $employee->id)->latest('work_date')->limit(10)->get(),
            'leaves' => $employee->leaveRequests()->with('leaveType')->limit(10)->get(),
            'balances' => $employee->leaveBalances()->with('leaveType')->where('year', today()->year)->get(),
            'shifts' => Shift::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'members' => Gate::allows('linkUser', $employee) ? $this->linkableMembers() : collect(),
            'roles' => Role::query()->where('is_system', false)->orderBy('id')->get(),
            'history' => $user->can('employees.view') ? $this->history($employee) : collect(),
        ]);
    }

    public function edit(Employee $employee): View
    {
        Gate::authorize('update', $employee);

        return view('tenant.hr.employees.form', ['employee' => $employee, ...$this->options($employee)]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->safe()->except('photo'));
        $this->savePhoto($request, $employee);

        return redirect()->route('tenant.employees.show', ['employee' => $employee])->with('status', __('Employee saved.'));
    }

    /** Photos are private files streamed after authorization. */
    public function photo(Employee $employee): StreamedResponse
    {
        Gate::authorize('view', $employee);
        abort_unless($employee->photo_path && Storage::disk('local')->exists($employee->photo_path), 404);

        return Storage::disk('local')->response($employee->photo_path, null, ['Cache-Control' => 'private, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function attach(Request $request, Employee $employee, AttachmentService $files): RedirectResponse
    {
        Gate::authorize('documents', $employee);
        Gate::authorize('update', $employee);
        $request->validate(['file' => ['required', ...AttachmentService::rules()], 'category' => ['nullable', 'string', 'max:40']]);
        $files->store($request->file('file'), $employee, $request->input('category') ?: 'document');

        return back()->with('status', __('File uploaded.'));
    }

    /**
     * Link the employee to a login: an existing member of THIS factory, or
     * create an account (via the standard invite flow: set-password email).
     */
    public function linkUser(Request $request, Employee $employee, MemberInviter $inviter): RedirectResponse
    {
        Gate::authorize('linkUser', $employee);

        if ($request->filled('membership_id')) {
            $data = $request->validate(['membership_id' => ['integer', TenantRule::exists('memberships', withArchived: true)]]);
            $membership = Membership::query()->findOrFail($data['membership_id']);
            $userId = $membership->user_id;
        } else {
            $data = $request->validate([
                'email' => ['required', 'email', 'max:190'],
                'roles' => ['required', 'array', 'min:1'],
                'roles.*' => ['integer', TenantRule::exists('roles', withArchived: true)->where('is_system', 0)],
            ]);
            $membership = Membership::query()->whereHas('user', fn ($q) => $q->where('email', Str::lower($data['email'])))->first()
                ?? $inviter->invite($this->context->get(), $data['email'], $employee->displayName(), $data['roles'], $employee->position?->displayName(), $request->user());
            $userId = $membership->user_id;
        }

        if (Employee::query()->where('user_id', $userId)->where('id', '!=', $employee->id)->exists()) {
            throw ValidationException::withMessages(['membership_id' => __('This account is already linked to another employee.')]);
        }

        $old = $employee->user_id;
        $employee->forceFill(['user_id' => $userId])->save();
        app(AuditLogger::class)->log('employee.user_linked', $employee, ['user_id' => $old], ['user_id' => $userId]);

        return back()->with('status', __('Login account linked.'));
    }

    public function unlinkUser(Employee $employee): RedirectResponse
    {
        Gate::authorize('linkUser', $employee);
        $old = $employee->user_id;
        $employee->forceFill(['user_id' => null])->save();
        app(AuditLogger::class)->log('employee.user_unlinked', $employee, ['user_id' => $old], ['user_id' => null]);

        return back()->with('status', __('Login account unlinked. The account itself was not removed.'));
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $blocked = $employee->subordinates()->exists() ? __('Other employees report to this employee. Change their manager first.') : null;

        return $this->archive($employee, 'tenant.employees.index', $blocked);
    }

    public function restore(Employee $employee): RedirectResponse
    {
        return $this->restoreArchived($employee);
    }

    protected function savePhoto(Request $request, Employee $employee): void
    {
        if (! $request->hasFile('photo')) {
            return;
        }

        $path = $request->file('photo')->storeAs(
            'tenants/'.$this->context->id().'/employee-photos',
            Str::uuid().'.'.$request->file('photo')->extension(),
            ['disk' => 'local'],
        );
        $employee->forceFill(['photo_path' => $path])->save();
    }

    protected function linkableMembers()
    {
        $linked = Employee::query()->whereNotNull('user_id')->pluck('user_id');

        return Membership::query()->where('status', 'active')->whereNotIn('user_id', $linked)->with('user')->get();
    }

    protected function options(?Employee $employee = null): array
    {
        $exclude = $employee?->exists ? array_merge([$employee->id], $employee->descendantIds()) : [];

        return [
            'units' => OrgUnit::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'positions' => Position::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'titles' => JobTitle::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'managers' => Employee::query()->whereNotIn('id', $exclude)->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
            'facilities' => FacilityNode::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'shifts' => Shift::query()->where('is_active', true)->orderBy('name_ar')->get(),
        ];
    }
}
