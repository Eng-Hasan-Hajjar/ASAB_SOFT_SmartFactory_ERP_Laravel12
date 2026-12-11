<?php

namespace App\Http\Controllers\Tenant\Organization;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\JobTitle;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobTitleController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JobTitle::class);
        $query = JobTitle::query()->withCount('employees');
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'code']);

        return view('tenant.org.job-titles.index', ['titles' => $query->orderBy('name_ar')->paginate(30)->withQueryString()]);
    }

    public function create(): View
    {
        Gate::authorize('create', JobTitle::class);

        return view('tenant.org.job-titles.form', ['title' => new JobTitle]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', JobTitle::class);
        JobTitle::create($this->validated($request));

        return redirect()->route('tenant.job-titles.index')->with('status', __('Saved.'));
    }

    public function edit(JobTitle $jobTitle): View
    {
        Gate::authorize('update', $jobTitle);

        return view('tenant.org.job-titles.form', ['title' => $jobTitle, 'history' => $this->history($jobTitle)]);
    }

    public function update(Request $request, JobTitle $jobTitle): RedirectResponse
    {
        Gate::authorize('update', $jobTitle);
        $jobTitle->update($this->validated($request, $jobTitle));

        return redirect()->route('tenant.job-titles.index')->with('status', __('Saved.'));
    }

    public function toggle(JobTitle $jobTitle): RedirectResponse
    {
        return $this->toggleActive($jobTitle);
    }

    public function destroy(JobTitle $jobTitle): RedirectResponse
    {
        return $this->archive($jobTitle, 'tenant.job-titles.index');
    }

    public function restore(JobTitle $jobTitle): RedirectResponse
    {
        return $this->restoreArchived($jobTitle);
    }

    protected function validated(Request $request, ?JobTitle $title = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:30', TenantRule::unique('job_titles', 'code', $title?->id)],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }
}
