<?php

namespace App\Http\Requests\Tenant;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('member'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'job_title' => ['nullable', 'string', 'max:120'],
            'roles' => ['array'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')
                ->where('tenant_id', app(TenantContext::class)->id())
                ->where('is_system', 0)],
        ];
    }
}
