<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\UpdateSettingsRequest;
use App\Services\TenantSettings;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const PROFILE_FIELDS = ['name_ar', 'name_en', 'legal_name', 'industry', 'tax_number', 'commercial_register', 'email', 'phone', 'address', 'country'];

    public const PREFERENCE_FIELDS = ['locale', 'timezone', 'currency', 'date_format', 'fiscal_year_start_month', 'week_start'];

    public function edit(TenantContext $context, TenantSettings $settings): View
    {
        Gate::authorize('settings.view');
        $tenant = $context->get();

        return view('tenant.settings', [
            'tenant' => $tenant,
            'prefs' => $settings->all($tenant),
            'canUpdate' => Gate::allows('settings.update'),
        ]);
    }

    public function update(UpdateSettingsRequest $request, TenantContext $context, TenantSettings $settings): RedirectResponse
    {
        $data = $request->validated();
        $tenant = $context->get();

        DB::transaction(function () use ($tenant, $data, $settings) {
            $profile = array_intersect_key($data, array_flip(self::PROFILE_FIELDS));
            if (isset($profile['country'])) {
                $profile['country'] = strtoupper($profile['country']);
            }
            $tenant->update($profile);

            $prefs = array_intersect_key($data, array_flip(self::PREFERENCE_FIELDS));
            $prefs['fiscal_year_start_month'] = (int) $prefs['fiscal_year_start_month'];
            $prefs['week_start'] = (int) $prefs['week_start'];
            $settings->put($tenant, $prefs);
        });

        return redirect()->route('tenant.settings.edit')->with('status', __('Settings saved.'));
    }
}
