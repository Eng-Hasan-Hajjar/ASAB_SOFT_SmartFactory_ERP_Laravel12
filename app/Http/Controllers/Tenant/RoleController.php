<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Services\PermissionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(protected PermissionRegistry $registry) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()->withCount(['permissions', 'memberships'])->orderByDesc('is_system')->orderBy('id')->get();

        return view('tenant.roles.index', compact('roles'));
    }

    public function create(): View
    {
        Gate::authorize('create', Role::class);

        return view('tenant.roles.form', ['role' => new Role, 'groups' => $this->registry->grouped(), 'selected' => []]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $role = Role::create([
                'key' => $data['key'], 'name_ar' => $data['name_ar'], 'name_en' => $data['name_en'],
                'description' => $data['description'] ?? null, 'is_system' => false,
            ]);
            $this->syncPermissions($role, $data['permissions'] ?? []);
        });

        return redirect()->route('tenant.roles.index')->with('status', __('Role created.'));
    }

    public function edit(Role $role): View
    {
        Gate::authorize('update', $role);

        return view('tenant.roles.form', [
            'role' => $role,
            'groups' => $this->registry->grouped(),
            'selected' => $role->permissions()->pluck('key')->all(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($role, $data) {
            $role->update(['name_ar' => $data['name_ar'], 'name_en' => $data['name_en'], 'description' => $data['description'] ?? null]);
            $this->syncPermissions($role, $data['permissions'] ?? []);
        });

        return redirect()->route('tenant.roles.index')->with('status', __('Role updated.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        if ($role->memberships()->exists()) {
            return back()->withErrors(['role' => __('This role is assigned to members. Remove it from them first.')]);
        }

        $role->delete();

        return redirect()->route('tenant.roles.index')->with('status', __('Role deleted.'));
    }

    /** @param list<string> $keys */
    protected function syncPermissions(Role $role, array $keys): void
    {
        $before = $role->permissions()->pluck('key')->sort()->values()->all();
        $role->permissions()->sync(Permission::query()->whereIn('key', $keys)->pluck('id')->all());
        $after = $role->permissions()->pluck('key')->sort()->values()->all();

        if ($before !== $after) {
            app(AuditLogger::class)->log('role.permissions_changed', $role, ['permissions' => $before], ['permissions' => $after]);
        }
    }
}
