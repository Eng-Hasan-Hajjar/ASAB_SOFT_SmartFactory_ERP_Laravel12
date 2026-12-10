<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('settings.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:190'],
            'industry' => ['required', Rule::in(config('erp.industries'))],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'commercial_register' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'locale' => ['required', Rule::in(array_keys(config('erp.locales')))],
            'timezone' => ['required', 'timezone:all'],
            'currency' => ['required', Rule::in(config('erp.currencies'))],
            'date_format' => ['required', Rule::in(config('erp.date_formats'))],
            'fiscal_year_start_month' => ['required', 'integer', 'between:1,12'],
            'week_start' => ['required', 'integer', 'between:0,6'],
        ];
    }
}
