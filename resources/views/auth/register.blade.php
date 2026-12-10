<x-layouts.guest>
    <h1 class="text-2xl font-bold">{{ __('Create your factory account') }}</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500 dark:text-slate-400">{{ __('You will be the owner of the new factory workspace.') }}</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4" novalidate>
        @csrf
        <fieldset class="space-y-4">
            <legend class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ __('Your account') }}</legend>
            <x-input name="name" :label="__('Full name')" autocomplete="name" required autofocus />
            <x-input name="email" type="email" :label="__('Email')" autocomplete="username" required dir="ltr" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="password" type="password" :label="__('Password')" autocomplete="new-password" required dir="ltr" />
                <x-input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required dir="ltr" />
            </div>
        </fieldset>
        <fieldset class="space-y-4 border-t border-slate-200 pt-4 dark:border-slate-800">
            <legend class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ __('Your factory') }}</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="factory_name_ar" :label="__('Factory name (Arabic)')" required dir="rtl" />
                <x-input name="factory_name_en" :label="__('Factory name (English)')" required dir="ltr" />
            </div>
            <x-select name="industry" :label="__('Industry')" :placeholder="__('Select…')"
                      :options="collect(config('erp.industries'))->mapWithKeys(fn ($i) => [$i => __('industry.'.$i)])->all()" required />
        </fieldset>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="terms" value="1" class="mt-0.5 size-4 rounded border-slate-300" @checked(old('terms'))>
            <span>{{ __('I agree to the terms of service and privacy policy.') }}</span>
        </label>
        @error('terms')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        <button type="submit" class="btn btn-primary w-full">{{ __('Create account') }}</button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
        {{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-400">{{ __('Sign in') }}</a>
    </p>
</x-layouts.guest>
