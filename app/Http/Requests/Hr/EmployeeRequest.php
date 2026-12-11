<?php

namespace App\Http\Requests\Hr;

use App\Models\Employee;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee ? $this->user()->can('update', $employee) : $this->user()->can('create', Employee::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'employee_no' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/_.]+$/', TenantRule::unique('employees', 'employee_no', $employee?->id)],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before:-14 years'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:300'],
            'hire_date' => ['nullable', 'date'],
            'employment_type' => ['required', Rule::in(Employee::EMPLOYMENT_TYPES)],
            'status' => ['required', Rule::in(Employee::STATUSES)],
            'org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'position_id' => ['nullable', 'integer', TenantRule::exists('positions')],
            'job_title_id' => ['nullable', 'integer', TenantRule::exists('job_titles')],
            'manager_id' => ['nullable', 'integer', TenantRule::exists('employees'), Rule::notIn(array_filter([$employee?->id]))],
            'facility_node_id' => ['nullable', 'integer', TenantRule::exists('facility_nodes')],
            'shift_id' => ['nullable', 'integer', TenantRule::exists('shifts')],
            'qualifications' => ['nullable', 'string', 'max:5000'],
            'skills' => ['nullable', 'string', 'max:5000'],
            'experience' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terminated_at' => ['nullable', 'date', 'required_if:status,terminated'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
