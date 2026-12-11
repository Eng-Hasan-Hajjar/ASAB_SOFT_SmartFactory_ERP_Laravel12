<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreMemberRequest;
use App\Http\Requests\Tenant\UpdateMemberRequest;
use App\Models\Membership;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Services\MemberInviter;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Membership::class);

        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        $members = Membership::query()
            ->with(['user', 'roles'])
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when(in_array($status, [Membership::STATUS_ACTIVE, Membership::STATUS_SUSPENDED], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('is_owner')->orderBy('id')
            ->paginate(20)->withQueryString();

        return view('tenant.members.index', compact('members', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('create', Membership::class);

        return view('tenant.members.create', ['roles' => $this->assignableRoles()]);
    }

    public function store(StoreMemberRequest $request, MemberInviter $inviter): RedirectResponse
    {
        $data = $request->validated();
        $inviter->invite($this->context->get(), $data['email'], $data['name'], $data['roles'], $data['job_title'] ?? null, $request->user());

        return redirect()->route('tenant.members.index')->with('status', __('Member added. New users receive an email to set their password.'));
    }

    public function edit(Membership $member): View
    {
        Gate::authorize('update', $member);
        $member->load(['user', 'roles']);

        return view('tenant.members.edit', ['member' => $member, 'roles' => $this->assignableRoles()]);
    }

    public function update(UpdateMemberRequest $request, Membership $member): RedirectResponse
    {
        $data = $request->validated();
        $member->update(['job_title' => $data['job_title'] ?? null]);

        // Owners keep the locked owner role; other roles are editable.
        $ownerRoleIds = $member->roles()->where('is_system', true)->pluck('roles.id')->all();
        $before = $member->roles()->pluck('roles.id')->sort()->values()->all();
        $member->syncRoles(array_merge($ownerRoleIds, $data['roles'] ?? []));
        $after = $member->roles()->pluck('roles.id')->sort()->values()->all();

        if ($before !== $after) {
            app(AuditLogger::class)->log('membership.roles_changed', $member, ['roles' => $before], ['roles' => $after]);
        }

        return redirect()->route('tenant.members.index')->with('status', __('Member updated.'));
    }

    public function suspend(Membership $member): RedirectResponse
    {
        Gate::authorize('suspend', $member);
        $member->update(['status' => Membership::STATUS_SUSPENDED]);

        return back()->with('status', __('Member suspended.'));
    }

    public function activate(Membership $member): RedirectResponse
    {
        Gate::authorize('suspend', $member);

        if (! $member->isActive() && $this->context->get()->userLimitReached()) {
            return back()->withErrors(['general' => __('The licensed user limit (:max) for this factory has been reached.', ['max' => $this->context->get()->max_users])]);
        }
        $member->update(['status' => Membership::STATUS_ACTIVE]);

        return back()->with('status', __('Member reactivated.'));
    }

    public function destroy(Membership $member): RedirectResponse
    {
        Gate::authorize('delete', $member);
        $member->delete();

        return redirect()->route('tenant.members.index')->with('status', __('Member removed from this factory.'));
    }

    protected function assignableRoles()
    {
        return Role::query()->where('is_system', false)->orderBy('id')->get();
    }
}
