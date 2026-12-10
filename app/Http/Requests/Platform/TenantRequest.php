<?php

namespace App\Http\Requests\Platform;

use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = $this->route('platformTenant');

        return $tenant ? $this->user()->can('update', $tenant) : $this->user()->can('create', Tenant::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creating = ! $this->route('platformTenant');

        return [
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'industry' => ['required', Rule::in(config('erp.industries'))],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'owner_name' => [$creating ? 'required' : 'prohibited', 'string', 'max:120'],
            'owner_email' => [$creating ? 'required' : 'prohibited', 'email', 'max:190'],
        ];
    }
}
