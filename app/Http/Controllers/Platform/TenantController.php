<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\TenantRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * ASAB SOFT operators manage subscribing factories.
 */
class TenantController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tenant::class);

        $search = trim((string) $request->query('q'));
        $tenants = Tenant::query()
            ->withCount('memberships')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name_ar', 'like', "%{$search}%")->orWhere('name_en', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")))
            ->latest('id')->paginate(20)->withQueryString();

        return view('platform.tenants.index', compact('tenants', 'search'));
    }

    public function create(): View
    {
        Gate::authorize('create', Tenant::class);

        return view('platform.tenants.form', ['tenant' => new Tenant]);
    }

    public function store(TenantRequest $request, TenantProvisioner $provisioner): RedirectResponse
    {
        $data = $request->validated();
        $email = Str::lower($data['owner_email']);

        [$tenant, $newOwner] = DB::transaction(function () use ($data, $email, $provisioner) {
            $owner = User::query()->where('email', $email)->first();
            $newOwner = ! $owner;
            $owner ??= User::create(['name' => $data['owner_name'], 'email' => $email, 'password' => Str::password(40)]);

            $tenant = $provisioner->provision([
                'name_ar' => $data['name_ar'], 'name_en' => $data['name_en'], 'industry' => $data['industry'],
                'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
                'country' => isset($data['country']) ? strtoupper($data['country']) : null,
            ], $owner);

            return [$tenant, $newOwner];
        });

        if ($newOwner) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        return redirect()->route('platform.tenants.index')->with('status', __('Factory :name created.', ['name' => $tenant->displayName()]));
    }

    public function edit(Tenant $platformTenant): View
    {
        Gate::authorize('update', $platformTenant);

        return view('platform.tenants.form', ['tenant' => $platformTenant]);
    }

    public function update(TenantRequest $request, Tenant $platformTenant): RedirectResponse
    {
        $data = $request->validated();
        if (isset($data['country'])) {
            $data['country'] = strtoupper($data['country']);
        }
        $platformTenant->update($data);

        return redirect()->route('platform.tenants.index')->with('status', __('Factory updated.'));
    }

    public function status(Request $request, Tenant $platformTenant): RedirectResponse
    {
        Gate::authorize('suspend', $platformTenant);
        $data = $request->validate(['status' => ['required', 'in:active,suspended']]);

        $platformTenant->update([
            'status' => $data['status'],
            'suspended_at' => $data['status'] === Tenant::STATUS_SUSPENDED ? now() : null,
        ]);

        return back()->with('status', __('Factory status updated.'));
    }
}
