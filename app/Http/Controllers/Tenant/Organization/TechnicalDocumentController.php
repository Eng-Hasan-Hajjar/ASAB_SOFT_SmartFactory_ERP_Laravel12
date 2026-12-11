<?php

namespace App\Http\Controllers\Tenant\Organization;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FacilityNode;
use App\Models\OrgUnit;
use App\Models\TechnicalDocument;
use App\Services\AttachmentService;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TechnicalDocumentController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TechnicalDocument::class);

        $query = TechnicalDocument::query()->with(['facility', 'orgUnit', 'owner'])->withCount('attachments')
            ->when($request->filled('doc_type'), fn ($q) => $q->where('doc_type', $request->query('doc_type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('facility_node_id'), fn ($q) => $q->where('facility_node_id', $request->integer('facility_node_id')))
            ->when($request->boolean('review_due'), fn ($q) => $q->whereNotNull('review_date')->whereDate('review_date', '<=', today()->addDays(30)->toDateString()));
        $this->applyListFilters($query, $request, ['title', 'code'], hasActiveFlag: false);

        return view('tenant.org.documents.index', [
            'documents' => $query->latest('id')->paginate(25)->withQueryString(),
            'facilities' => FacilityNode::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', TechnicalDocument::class);

        return view('tenant.org.documents.form', ['document' => new TechnicalDocument(['doc_type' => 'sop']), ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TechnicalDocument::class);
        $document = TechnicalDocument::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('tenant.technical-documents.show', ['technicalDocument' => $document])->with('status', __('Saved.'));
    }

    public function show(TechnicalDocument $technicalDocument): View
    {
        Gate::authorize('view', $technicalDocument);
        $technicalDocument->load(['facility', 'orgUnit', 'owner', 'creator', 'attachments.uploader']);

        return view('tenant.org.documents.show', ['document' => $technicalDocument, 'history' => $this->history($technicalDocument)]);
    }

    public function edit(TechnicalDocument $technicalDocument): View
    {
        Gate::authorize('update', $technicalDocument);

        return view('tenant.org.documents.form', ['document' => $technicalDocument, ...$this->options()]);
    }

    public function update(Request $request, TechnicalDocument $technicalDocument): RedirectResponse
    {
        Gate::authorize('update', $technicalDocument);
        $technicalDocument->update($this->validated($request, $technicalDocument));

        return redirect()->route('tenant.technical-documents.show', ['technicalDocument' => $technicalDocument])->with('status', __('Saved.'));
    }

    public function attach(Request $request, TechnicalDocument $technicalDocument, AttachmentService $files): RedirectResponse
    {
        Gate::authorize('update', $technicalDocument);
        $request->validate(['file' => ['required', ...AttachmentService::rules()]]);
        $files->store($request->file('file'), $technicalDocument, 'technical');

        return back()->with('status', __('File uploaded.'));
    }

    public function destroy(TechnicalDocument $technicalDocument): RedirectResponse
    {
        return $this->archive($technicalDocument, 'tenant.technical-documents.index');
    }

    public function restore(TechnicalDocument $technicalDocument): RedirectResponse
    {
        return $this->restoreArchived($technicalDocument);
    }

    protected function validated(Request $request, ?TechnicalDocument $document = null): array
    {
        return $request->validate([
            'doc_type' => ['required', Rule::in(TechnicalDocument::TYPES)],
            'code' => ['nullable', 'string', 'max:40', TenantRule::unique('technical_documents', 'code', $document?->id)],
            'title' => ['required', 'string', 'max:200'],
            'version' => ['required', 'string', 'max:20'],
            'status' => ['required', Rule::in(TechnicalDocument::STATUSES)],
            'facility_node_id' => ['nullable', 'integer', TenantRule::exists('facility_nodes')],
            'org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'owner_employee_id' => ['nullable', 'integer', TenantRule::exists('employees')],
            'effective_date' => ['nullable', 'date'],
            'review_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'body' => ['nullable', 'string', 'max:100000'],
        ]);
    }

    protected function options(): array
    {
        return [
            'facilities' => FacilityNode::query()->orderBy('name_ar')->get(),
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
            'employees' => Employee::query()->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
        ];
    }
}
