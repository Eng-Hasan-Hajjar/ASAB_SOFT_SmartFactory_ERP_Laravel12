<?php

namespace App\Models\Concerns;

/** name_ar / name_en display helper. */
trait HasLocalizedName
{
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $ar = (string) ($this->getAttributes()['name_ar'] ?? '');
        $en = (string) ($this->getAttributes()['name_en'] ?? '');

        return $locale === 'ar' ? ($ar !== '' ? $ar : $en) : ($en !== '' ? $en : $ar);
    }
}
