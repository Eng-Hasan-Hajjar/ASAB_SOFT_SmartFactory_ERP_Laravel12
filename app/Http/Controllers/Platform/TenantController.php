<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\TenantRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LicenseManager;
use App\Services\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * ASAB SOFT operators manage subscribing factories and their licences.
 * Operators do NOT gain access to a factory's operational data.
 */
class TenantController extends Controller
{
    public function __construct(protected LicenseManager $licenses) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tenant::class);

        $search = trim((string) $request->query('q'));
        $status = $request->query('status');
        $warnDays = (int) config('erp.license_expiry_warning_days', 30);

        $tenants = Tenant::query()
            ->withCount(['memberships as active_members_count' => fn ($q) => $q->where('status', 'active')])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name_ar', 'like', "%{$search}%")->orWhere('name_en', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")->orWhere('legal_name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%")))
            ->when(in_array($status, config('erp.tenant_statuses'), true), fn ($q) => $q->effectiveStatus($status))
            ->when($request->filled('license_type'), fn ($q) => $q->where('license_type', $request->query('license_type')))
            ->when($request->boolean('expiring'), fn ($q) => $q->whereIn('status', Tenant::OPERATIONAL)->whereNotNull('license_ends_at')
                ->whereBetween('license_ends_at', [today()->toDateString(), today()->addDays($warnDays)->toDateString()]))
            ->latest('id')->paginate(20)->withQueryString();

        // Real statistics by EFFECTIVE status.
        $stats = collect(config('erp.tenant_statuses'))->mapWithKeys(fn ($s) => [$s => Tenant::query()->effectiveStatus($s)->count()]);
        $stats['expiring'] = Tenant::query()->whereIn('status', Tenant::OPERATIONAL)->whereNotNull('license_ends_at')
            ->whereBetween('license_ends_at', [today()->toDateString(), today()->addDays($warnDays)->toDateString()])->count();

        return view('platform.tenants.index', compact('tenants', 'search', 'stats', 'warnDays'));
    }

    public function create(): View
    {
        Gate::authorize('create', Tenant::class);

        return view('platform.tenants.form', ['tenant' => new Tenant([
            'license_type' => 'trial', 'license_starts_at' => today(), 'license_ends_at' => today()->addDays(30),
        ])]);
    }

    public function store(TenantRequest $request, TenantProvisioner $provisioner): RedirectResponse
    {
        $email = Str::lower($request->validated('owner_email'));
        $attributes = $request->tenantData();
        $attributes['status'] = $request->validated('initial_status') ?: ($attributes['license_type'] === 'trial' ? Tenant::STATUS_TRIAL : Tenant::STATUS_ACTIVE);

        [$tenant, $newOwner] = DB::transaction(function () use ($request, $email, $provisioner, $attributes) {
            $owner = User::query()->where('email', $email)->first();
            $newOwner = ! $owner;
            $owner ??= User::create(['name' => $request->validated('owner_name'), 'email' => $email, 'password' => Str::password(40)]);

            $tenant = $provisioner->provision($attributes, $owner);
            $this->licenses->record($tenant, 'created', $request->user(), [
                'to_status' => $tenant->status, 'to_ends_at' => $tenant->license_ends_at?->toDateString(),
                'changes' => ['license_type' => $tenant->license_type, 'max_users' => $tenant->max_users, 'enabled_modules' => $tenant->enabled_modules],
            ]);

            return [$tenant, $newOwner];
        });

        if ($newOwner) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        return redirect()->route('platform.tenants.index')->with('status', __('Factory :name created.', ['name' => $tenant->displayName()]));
    }

    public function show(Tenant $platformTenant): View
    {
        Gate::authorize('update', $platformTenant);
        $platformTenant->loadCount(['memberships as active_members_count' => fn ($q) => $q->where('status', 'active')]);

        return view('platform.tenants.show', [
            'tenant' => $platformTenant,
            'events' => $platformTenant->licenseEvents()->with('actor')->limit(50)->get(),
            'owners' => $platformTenant->memberships()->where('is_owner', true)->with('user')->get(),
        ]);
    }

    public function edit(Tenant $platformTenant): View
    {
        Gate::authorize('update', $platformTenant);

        return view('platform.tenants.form', ['tenant' => $platformTenant]);
    }

    public function update(TenantRequest $request, Tenant $platformTenant): RedirectResponse
    {
        $this->licenses->update($platformTenant, $request->tenantData(), $request->user());

        return redirect()->route('platform.tenants.show', ['platformTenant' => $platformTenant])->with('status', __('Factory updated.'));
    }

    public function renew(Request $request, Tenant $platformTenant): RedirectResponse
    {
        Gate::authorize('update', $platformTenant);
        $data = $request->validate([
            'license_ends_at' => ['required', 'date', 'after_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $this->licenses->renew($platformTenant, Carbon::parse($data['license_ends_at']), $data['reason'] ?? null, $request->user());

        return back()->with('status', __('Licence renewed.'));
    }

    public function status(Request $request, Tenant $platformTenant): RedirectResponse
    {
        Gate::authorize('suspend', $platformTenant);
        $data = $request->validate([
            'status' => ['required', Rule::in(config('erp.tenant_statuses'))],
            'reason' => ['nullable', 'string', 'max:500', Rule::requiredIf(fn () => in_array($request->input('status'), ['suspended', 'inactive'], true))],
        ]);
        $this->licenses->changeStatus($platformTenant, $data['status'], $data['reason'] ?? null, $request->user());

        return back()->with('status', __('Factory status updated.'));
    }
}
