<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

class PreferenceController extends Controller
{
    public function locale(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('erp.locales')), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->saveQuietly();

        return back();
    }

    public function theme(Request $request): RedirectResponse|Response
    {
        $data = $request->validate(['theme' => ['required', 'in:'.implode(',', config('erp.themes'))]]);

        $request->user()?->forceFill(['theme' => $data['theme']])->saveQuietly();
        Cookie::queue('theme', $data['theme'], 60 * 24 * 365, httpOnly: false);

        return $request->ajax() || $request->wantsJson() ? response()->noContent() : back();
    }
}
