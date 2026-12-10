<?php

namespace App\Http\Requests\Tenant;

use App\Models\Membership;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Membership::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'roles' => ['required', 'array', 'min:1'],
            // Only roles of THIS factory, and never the locked owner role.
            'roles.*' => ['integer', Rule::exists('roles', 'id')
                ->where('tenant_id', app(TenantContext::class)->id())
                ->where('is_system', 0)],
        ];
    }
}
