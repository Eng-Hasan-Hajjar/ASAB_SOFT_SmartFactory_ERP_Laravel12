<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Services\AttachmentService;
use App\Services\DocumentSequence;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Contracts are sensitive: contracts.view / contracts.manage, and the salary
 * figures additionally require salary.view / salary.manage.
 */
class ContractController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', EmploymentContract::class);
        $days = (int) config('erp.hr.contract_expiry_warning_days', 30);

        $contracts = EmploymentContract::query()->with('employee')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->boolean('expiring'), fn ($q) => $q->where('status', 'active')->whereNotNull('end_date')
                ->whereBetween('end_date', [today()->toDateString(), today()->addDays($days)->toDateString()]))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('contract_no', 'like', '%'.$request->query('q').'%')
                ->orWhereHas('employee', fn ($e) => $e->where('name_ar', 'like', '%'.$request->query('q').'%')->orWhere('name_en', 'like', '%'.$request->query('q').'%'))))
            ->orderByRaw('end_date is null')->orderBy('end_date')->paginate(25)->withQueryString();

        return view('tenant.hr.contracts.index', [
            'contracts' => $contracts,
            'expiringCount' => EmploymentContract::query()->where('status', 'active')->whereNotNull('end_date')
                ->whereBetween('end_date', [today()->toDateString(), today()->addDays($days)->toDateString()])->count(),
            'warningDays' => $days,
            'canSalary' => Gate::allows('salary.view'),
        ]);
    }

    public function create(Employee $employee): View
    {
        Gate::authorize('manageContracts', $employee);

        return view('tenant.hr.contracts.form', [
            'employee' => $employee,
            'contract' => new EmploymentContract(['start_date' => today(), 'contract_type' => 'fixed_term', 'status' => 'active']),
            'canSalary' => Gate::allows('salary.manage'),
        ]);
    }

    public function store(Request $request, Employee $employee, DocumentSequence $sequence): RedirectResponse
    {
        Gate::authorize('manageContracts', $employee);
        $data = $this->validated($request);
        $data['contract_no'] = $data['contract_no'] ?? $sequence->next('contract', 'CON');

        $employee->contracts()->create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('tenant.employees.show', ['employee' => $employee, 'tab' => 'contracts'])->with('status', __('Contract saved.'));
    }

    public function edit(EmploymentContract $contract): View
    {
        Gate::authorize('update', $contract);

        return view('tenant.hr.contracts.form', ['employee' => $contract->employee, 'contract' => $contract, 'canSalary' => Gate::allows('salary.manage')]);
    }

    public function update(Request $request, EmploymentContract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $contract->update($this->validated($request, $contract));

        return redirect()->route('tenant.employees.show', ['employee' => $contract->employee_id, 'tab' => 'contracts'])->with('status', __('Contract saved.'));
    }

    public function renewForm(EmploymentContract $contract): View
    {
        Gate::authorize('update', $contract);
        $start = ($contract->end_date ?? today())->copy()->addDay();

        return view('tenant.hr.contracts.renew', ['contract' => $contract->load('employee'), 'start' => $start, 'canSalary' => Gate::allows('salary.manage')]);
    }

    /** Renewal creates a NEW contract linked to the old one (history kept). */
    public function renew(Request $request, EmploymentContract $contract, DocumentSequence $sequence): RedirectResponse
    {
        Gate::authorize('update', $contract);
        abort_if(in_array($contract->status, ['renewed', 'terminated'], true), 422, __('This contract can no longer be renewed.'));

        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'basic_salary' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($contract, $data, $sequence, $request) {
            $new = $contract->replicate(['contract_no', 'status', 'renewed_from_id', 'created_by']);
            $new->fill([
                'contract_no' => $sequence->next('contract', 'CON'),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'status' => 'active',
                'renewed_from_id' => $contract->id,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            if (Gate::allows('salary.manage') && array_key_exists('basic_salary', $data) && $data['basic_salary'] !== null) {
                $new->basic_salary = $data['basic_salary'];
            }
            $new->save();
            $contract->update(['status' => 'renewed']);
        });

        return redirect()->route('tenant.employees.show', ['employee' => $contract->employee_id, 'tab' => 'contracts'])->with('status', __('Contract renewed.'));
    }

    public function terminate(Request $request, EmploymentContract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $data = $request->validate(['end_date' => ['required', 'date'], 'notes' => ['required', 'string', 'max:2000']]);
        $contract->update(['status' => 'terminated', 'end_date' => $data['end_date'], 'notes' => trim(($contract->notes ? $contract->notes."\n" : '').$data['notes'])]);

        return back()->with('status', __('Contract terminated.'));
    }

    public function attach(Request $request, EmploymentContract $contract, AttachmentService $files): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $request->validate(['file' => ['required', ...AttachmentService::rules()]]);
        $files->store($request->file('file'), $contract, 'contract');

        return back()->with('status', __('File uploaded.'));
    }

    protected function validated(Request $request, ?EmploymentContract $contract = null): array
    {
        $rules = [
            'contract_no' => ['nullable', 'string', 'max:40', TenantRule::unique('employment_contracts', 'contract_no', $contract?->id)],
            'contract_type' => ['required', Rule::in(EmploymentContract::TYPES)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date', Rule::requiredIf(fn () => $request->input('contract_type') === 'fixed_term')],
            'status' => ['required', Rule::in(['draft', 'active', 'expired', 'terminated'])],
            'weekly_hours' => ['nullable', 'numeric', 'min:0', 'max:168'],
            'probation_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'terms' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        // Salary figures are only accepted from users allowed to manage them.
        if (Gate::allows('salary.manage')) {
            $rules['basic_salary'] = ['nullable', 'numeric', 'min:0', 'max:999999999999'];
            $rules['currency'] = ['nullable', Rule::in(config('erp.currencies'))];
        }

        $data = $request->validate($rules);
        if (! $contract && empty($data['contract_no'])) {
            unset($data['contract_no']);
        }

        return $data;
    }
}
