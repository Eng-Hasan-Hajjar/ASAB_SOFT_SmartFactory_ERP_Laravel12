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

    protected function prepareForValidation(): void
    {
        // Backward compatible with Phase 01 forms: no licence fields = standard, all modules.
        if (! $this->has('license_type')) {
            $this->merge(['license_type' => $this->route('platformTenant')?->license_type ?? 'standard']);
        }
        if (! $this->has('all_modules') && ! $this->has('enabled_modules')) {
            $this->merge(['all_modules' => true]);
        }

        // An unchecked "all modules" box sends an explicit module list.
        if (! $this->boolean('all_modules')) {
            $this->merge(['enabled_modules' => array_values((array) $this->input('enabled_modules', []))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creating = ! $this->route('platformTenant');

        return [
            // Legal & commercial identity
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:190'],
            'industry' => ['required', Rule::in(config('erp.industries'))],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'commercial_register' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            // Licence
            'license_type' => ['required', Rule::in(config('erp.license_types'))],
            'license_starts_at' => ['nullable', 'date'],
            'license_ends_at' => ['nullable', 'date', 'after_or_equal:license_starts_at'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'all_modules' => ['boolean'],
            'enabled_modules' => ['nullable', 'array'],
            'enabled_modules.*' => [Rule::in(array_keys(config('erp.modules')))],
            // Owner (creation only)
            'owner_name' => [$creating ? 'required' : 'prohibited', 'string', 'max:120'],
            'owner_email' => [$creating ? 'required' : 'prohibited', 'email', 'max:190'],
            'initial_status' => [$creating ? 'nullable' : 'prohibited', Rule::in(Tenant::OPERATIONAL)],
        ];
    }

    /** @return array<string, mixed> */
    public function tenantData(): array
    {
        $data = $this->safe()->except(['owner_name', 'owner_email', 'all_modules', 'initial_status']);
        $data['enabled_modules'] = $this->boolean('all_modules') ? null : array_values($data['enabled_modules'] ?? []);
        if (! empty($data['country'])) {
            $data['country'] = strtoupper($data['country']);
        }

        return $data;
    }
}
