<?php

namespace App\Http\Controllers\Tenant\Correspondence;

use App\Http\Controllers\Controller;
use App\Http\Requests\Correspondence\CorrespondenceRequest;
use App\Models\Correspondence;
use App\Models\Employee;
use App\Models\OrgUnit;
use App\Services\AttachmentService;
use App\Services\AuditLogger;
use App\Services\CorrespondenceAccess;
use App\Services\CorrespondenceService;
use App\Support\TenantRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Correspondence & Document Management (F05). Every listing, search,
 * export, print, timeline and attachment goes through CorrespondenceAccess.
 */
class CorrespondenceController extends Controller
{
    public function __construct(protected CorrespondenceService $service, protected CorrespondenceAccess $access) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Correspondence::class);

        return view('tenant.correspondence.index', [
            'items' => $this->filtered($request)->with(['responsibleUnit', 'responsibleEmployee'])->withCount('attachments')
                ->latest('correspondence_date')->latest('id')->paginate(25)->withQueryString(),
            'overdueCount' => $this->access->scope(Correspondence::query(), $request->user())->overdue()->count(),
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export', Correspondence::class);
        $items = $this->filtered($request)->with('responsibleUnit')->latest('correspondence_date')->limit(5000)->get();
        app(AuditLogger::class)->log('correspondence.exported', null, [], [], ['count' => $items->count()]);

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Reference'), __('Type'), __('Title'), __('Sender'), __('Recipient'), __('Date'), __('Due date'), __('Priority'), __('Confidentiality'), __('Status'), __('Responsible department')]);
            foreach ($items as $c) {
                fputcsv($out, [$c->reference_no, __('corr_type.'.$c->type), $c->title, $c->sender_name, $c->recipient_name,
                    $c->correspondence_date?->toDateString(), $c->due_date?->toDateString(), __('priority.'.$c->priority),
                    __('confidentiality.'.$c->confidentiality), __('corr_status.'.$c->status), $c->responsibleUnit?->displayName()]);
            }
            fclose($out);
        }, 'correspondence-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Correspondence::class);
        $parent = null;
        if ($request->filled('parent')) {
            $parent = Correspondence::query()->findOrFail($request->integer('parent'));
            Gate::authorize('view', $parent);
        }

        return view('tenant.correspondence.form', [
            'item' => new Correspondence([
                'type' => $request->query('type', $parent ? 'outgoing' : 'incoming'),
                'correspondence_date' => today(), 'priority' => 'normal',
                'confidentiality' => $parent?->confidentiality ?? 'normal',
                'parent_id' => $parent?->id, 'title' => $parent ? __('Re:').' '.$parent->title : null,
                'recipient_name' => $parent?->sender_name, 'responsible_org_unit_id' => $parent?->responsible_org_unit_id,
            ]),
            'parent' => $parent,
            ...$this->options(),
        ]);
    }

    public function store(CorrespondenceRequest $request): RedirectResponse
    {
        $c = $this->service->create($request->safe()->except('files'), $request->user(), register: $request->boolean('register'));

        foreach ((array) $request->file('files', []) as $file) {
            app(AttachmentService::class)->store($file, $c, 'original');
        }

        return redirect()->route('tenant.correspondence.show', ['correspondence' => $c])->with('status', __('Correspondence saved with reference :ref.', ['ref' => $c->reference_no]));
    }

    public function show(Request $request, Correspondence $correspondence): View
    {
        Gate::authorize('view', $correspondence);
        $correspondence->load([
            'senderUnit', 'recipientUnit', 'responsibleUnit', 'responsibleEmployee', 'creator', 'parent',
            'assignments.orgUnit', 'assignments.employee', 'assignments.assigner', 'assignments.receiver',
            'actions.user', 'attachments.uploader', 'related', 'followUps',
        ]);
        $user = $request->user();

        return view('tenant.correspondence.show', [
            'item' => $correspondence,
            // Linked items are shown only if the user may see them.
            'related' => $correspondence->related->merge($correspondence->followUps)->merge(array_filter([$correspondence->parent]))
                ->unique('id')->filter(fn ($r) => $this->access->canView($user, $r)),
            'actionsAllowed' => collect(array_keys(CorrespondenceService::TRANSITIONS))
                ->filter(fn ($a) => ! in_array($a, ['assign', 'reply'], true) && $user->can('transition', [$correspondence, $a]))->values(),
            'canAssign' => $user->can('transition', [$correspondence, 'assign']),
            'canReply' => $user->can('transition', [$correspondence, 'reply']),
            'canNote' => $user->can('note', $correspondence),
            'canEdit' => $user->can('update', $correspondence),
            ...$this->options(),
        ]);
    }

    public function print(Correspondence $correspondence): View
    {
        Gate::authorize('view', $correspondence);
        $correspondence->load(['responsibleUnit', 'responsibleEmployee', 'assignments.orgUnit', 'assignments.employee', 'actions.user']);
        app(AuditLogger::class)->log('correspondence.printed', $correspondence);

        return view('tenant.correspondence.print', ['item' => $correspondence]);
    }

    public function edit(Correspondence $correspondence): View
    {
        Gate::authorize('update', $correspondence);

        return view('tenant.correspondence.form', ['item' => $correspondence, 'parent' => null, ...$this->options()]);
    }

    public function update(CorrespondenceRequest $request, Correspondence $correspondence): RedirectResponse
    {
        $this->service->update($correspondence, $request->safe()->except('files'), $request->user());

        return redirect()->route('tenant.correspondence.show', ['correspondence' => $correspondence])->with('status', __('Saved.'));
    }

    public function transition(Request $request, Correspondence $correspondence): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(CorrespondenceService::TRANSITIONS))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        Gate::authorize('transition', [$correspondence, $data['action']]);
        $this->service->transition($correspondence, $data['action'], $request->user(), $data['note'] ?? null);

        return back()->with('status', __('Status updated.'));
    }

    public function assign(Request $request, Correspondence $correspondence): RedirectResponse
    {
        Gate::authorize('transition', [$correspondence, 'assign']);
        $data = $request->validate([
            'org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units'), 'required_without:employee_id'],
            'employee_id' => ['nullable', 'integer', TenantRule::exists('employees'), 'required_without:org_unit_id'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'replace' => ['boolean'],
        ]);

        $this->service->assign($correspondence, $data['org_unit_id'] ?? null, $data['employee_id'] ?? null,
            $data['instructions'] ?? null, $data['due_date'] ?? null, $request->user(), $request->boolean('replace'));

        return back()->with('status', __('Correspondence assigned.'));
    }

    public function reply(Request $request, Correspondence $correspondence, AttachmentService $files): RedirectResponse
    {
        Gate::authorize('transition', [$correspondence, 'reply']);
        $request->validate(['body' => ['required', 'string', 'max:20000'], 'files' => ['nullable', 'array', 'max:10'], 'files.*' => AttachmentService::rules()]);
        $this->service->reply($correspondence, $request->input('body'), $request->user());
        foreach ((array) $request->file('files', []) as $file) {
            $files->store($file, $correspondence, 'reply');
        }

        return back()->with('status', __('Reply recorded.'));
    }

    public function note(Request $request, Correspondence $correspondence): RedirectResponse
    {
        Gate::authorize('note', $correspondence);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->service->note($correspondence, $data['body'], $request->user());

        return back()->with('status', __('Follow-up note added.'));
    }

    public function link(Request $request, Correspondence $correspondence): RedirectResponse
    {
        Gate::authorize('update', $correspondence);
        $data = $request->validate(['related_reference' => ['required', 'string', 'max:40']]);
        $related = Correspondence::query()->where('reference_no', $data['related_reference'])->first();

        // Unknown and not-visible references get the same answer (no existence leak).
        if (! $related || ! $this->access->canView($request->user(), $related)) {
            return back()->withErrors(['related_reference' => __('No accessible correspondence has this reference.')]);
        }

        $this->service->link($correspondence, $related, $request->user());

        return back()->with('status', __('Linked.'));
    }

    public function attach(Request $request, Correspondence $correspondence, AttachmentService $files): RedirectResponse
    {
        Gate::authorize('view', $correspondence);
        abort_unless($request->user()->can('update', $correspondence) || $request->user()->can('note', $correspondence), 403);
        $request->validate(['file' => ['required', ...AttachmentService::rules()]]);
        $files->store($request->file('file'), $correspondence, 'attachment');

        return back()->with('status', __('File uploaded.'));
    }

    /** Visible items + filters (shared by list and export). */
    protected function filtered(Request $request): Builder
    {
        $query = $this->access->scope(Correspondence::query(), $request->user());
        $q = trim((string) $request->query('q'));

        return $query
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('reference_no', 'like', "%$q%")->orWhere('title', 'like', "%$q%")
                ->orWhere('subject', 'like', "%$q%")->orWhere('keywords', 'like', "%$q%")->orWhere('sender_name', 'like', "%$q%")
                ->orWhere('recipient_name', 'like', "%$q%")->orWhere('external_reference', 'like', "%$q%")))
            ->when($request->filled('type'), fn ($w) => $w->where('type', $request->query('type')))
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->query('status')))
            ->when(! $request->filled('status') && ! $request->boolean('include_archived'), fn ($w) => $w->where('status', '!=', 'archived'))
            ->when($request->filled('priority'), fn ($w) => $w->where('priority', $request->query('priority')))
            ->when($request->filled('confidentiality'), fn ($w) => $w->where('confidentiality', $request->query('confidentiality')))
            ->when($request->filled('org_unit_id'), fn ($w) => $w->where('responsible_org_unit_id', $request->integer('org_unit_id')))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('correspondence_date', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('correspondence_date', '<=', $request->date('to')->toDateString()))
            ->when($request->boolean('overdue'), fn ($w) => $w->overdue());
    }

    protected function options(): array
    {
        return [
            'units' => OrgUnit::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'employees' => Employee::query()->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
        ];
    }
}
