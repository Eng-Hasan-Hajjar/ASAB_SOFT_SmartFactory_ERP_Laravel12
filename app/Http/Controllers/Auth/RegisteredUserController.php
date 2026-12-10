<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Self-service SaaS signup: creates the user AND their first factory,
 * where they become the owner.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        abort_unless(config('erp.allow_registration'), 404);

        return view('auth.register');
    }

    public function store(Request $request, TenantProvisioner $provisioner): RedirectResponse
    {
        abort_unless(config('erp.allow_registration'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'factory_name_ar' => ['required', 'string', 'max:150'],
            'factory_name_en' => ['required', 'string', 'max:150'],
            'industry' => ['required', Rule::in(config('erp.industries'))],
            'terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data, $provisioner) {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'locale' => app()->getLocale(),
            ]);

            $provisioner->provision([
                'name_ar' => $data['factory_name_ar'],
                'name_en' => $data['factory_name_en'],
                'industry' => $data['industry'],
                'email' => $user->email,
            ], $user, ['locale' => app()->getLocale()]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
