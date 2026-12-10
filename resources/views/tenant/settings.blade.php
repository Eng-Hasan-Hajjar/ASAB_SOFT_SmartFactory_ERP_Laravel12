<x-layouts.app :title="__('Factory settings')">
    <x-page-header :title="__('Factory settings')" :subtitle="__('Profile and regional preferences of this factory.')" />
    <form method="POST" action="{{ route('tenant.settings.update') }}" class="space-y-6" novalidate>
        @csrf @method('PUT')
        <fieldset @disabled(! $canUpdate) class="space-y-6">
            <section class="card p-6">
                <h2 class="mb-4 font-semibold">{{ __('Factory profile') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="name_ar" :label="__('Factory name (Arabic)')" :value="$tenant->name_ar" required dir="rtl" />
                    <x-input name="name_en" :label="__('Factory name (English)')" :value="$tenant->name_en" required dir="ltr" />
                    <x-input name="legal_name" :label="__('Legal name')" :value="$tenant->legal_name" />
                    <x-select name="industry" :label="__('Industry')" :value="$tenant->industry" :options="collect(config('erp.industries'))->mapWithKeys(fn ($i) => [$i => __('industry.'.$i)])->all()" />
                    <x-input name="tax_number" :label="__('Tax number')" :value="$tenant->tax_number" dir="ltr" />
                    <x-input name="commercial_register" :label="__('Commercial register')" :value="$tenant->commercial_register" dir="ltr" />
                    <x-input name="email" type="email" :label="__('Email')" :value="$tenant->email" dir="ltr" />
                    <x-input name="phone" :label="__('Phone')" :value="$tenant->phone" dir="ltr" />
                    <x-input name="country" :label="__('Country code (ISO-2)')" :value="$tenant->country" maxlength="2" dir="ltr" />
                    <x-input name="address" :label="__('Address')" :value="$tenant->address" />
                </div>
            </section>
            <section class="card p-6">
                <h2 class="mb-4 font-semibold">{{ __('Regional preferences') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <x-select name="locale" :label="__('Default language')" :value="$prefs['locale']" :options="collect(config('erp.locales'))->map(fn ($l) => $l['name'])->all()" />
                    <x-select name="timezone" :label="__('Timezone')" :value="$prefs['timezone']" :options="collect(timezone_identifiers_list())->mapWithKeys(fn ($t) => [$t => $t])->all()" />
                    <x-select name="currency" :label="__('Base currency')" :value="$prefs['currency']" :options="collect(config('erp.currencies'))->mapWithKeys(fn ($c) => [$c => $c])->all()" />
                    <x-select name="date_format" :label="__('Date format')" :value="$prefs['date_format']" :options="collect(config('erp.date_formats'))->mapWithKeys(fn ($f) => [$f => now()->format($f).'  ('.$f.')'])->all()" />
                    <x-select name="fiscal_year_start_month" :label="__('Fiscal year starts')" :value="$prefs['fiscal_year_start_month']" :options="collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Illuminate\Support\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('F')])->all()" />
                    <x-select name="week_start" :label="__('Week starts on')" :value="$prefs['week_start']" :options="collect(range(0, 6))->mapWithKeys(fn ($d) => [$d => \Illuminate\Support\Carbon::create(2023, 1, 1 + $d)->locale(app()->getLocale())->translatedFormat('l')])->all()" />
                </div>
            </section>
        </fieldset>
        @if ($canUpdate)
            <button class="btn btn-primary">{{ __('Save settings') }}</button>
        @else
            <p class="flex items-center gap-2 text-sm text-slate-500"><x-icon name="lock" class="size-4" /> {{ __('You can view these settings but not change them.') }}</p>
        @endif
    </form>
</x-layouts.app>
