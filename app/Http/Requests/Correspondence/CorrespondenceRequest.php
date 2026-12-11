<?php

namespace App\Http\Requests\Correspondence;

use App\Models\Correspondence;
use App\Services\AttachmentService;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrespondenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $c = $this->route('correspondence');

        return $c ? $this->user()->can('update', $c) : $this->user()->can('create', Correspondence::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Correspondence::TYPES)],
            'title' => ['required', 'string', 'max:250'],
            'subject' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:100000'],
            'sender_name' => ['nullable', 'string', 'max:200'],
            'sender_org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'recipient_name' => ['nullable', 'string', 'max:200'],
            'recipient_org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'responsible_org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'responsible_employee_id' => ['nullable', 'integer', TenantRule::exists('employees')],
            'correspondence_date' => ['required', 'date'],
            'received_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(Correspondence::PRIORITIES)],
            // The creator always keeps access to what they classify.
            'confidentiality' => ['required', Rule::in(Correspondence::LEVELS)],
            'keywords' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'external_reference' => ['nullable', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', TenantRule::exists('correspondences')],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => AttachmentService::rules(),
        ];
    }
}
