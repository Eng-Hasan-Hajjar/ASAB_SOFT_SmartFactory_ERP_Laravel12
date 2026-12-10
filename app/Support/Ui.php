<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/** Small presentation helpers shared by layouts. */
class Ui
{
    public static function dir(): string
    {
        return config('erp.locales.'.app()->getLocale().'.dir', 'ltr');
    }

    public static function theme(): string
    {
        $theme = Auth::user()?->theme ?? request()->cookie('theme', 'system');

        return in_array($theme, config('erp.themes'), true) ? $theme : 'system';
    }

    public static function otherLocale(): string
    {
        return app()->getLocale() === 'ar' ? 'en' : 'ar';
    }

    public static function htmlClass(): string
    {
        return self::theme() === 'dark' ? 'dark' : '';
    }
}
