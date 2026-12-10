<x-layouts.guest>
    <h1 class="text-2xl font-bold">{{ __('Sign in') }}</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500 dark:text-slate-400">{{ __('Welcome back. Sign in to your factory workspace.') }}</p>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
        @csrf
        <x-input name="email" type="email" :label="__('Email')" autocomplete="username" required autofocus dir="ltr" />
        <x-input name="password" type="password" :label="__('Password')" autocomplete="current-password" required dir="ltr" />
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-brand-700 dark:border-slate-700"> {{ __('Remember me') }}
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 hover:underline dark:text-brand-400">{{ __('Forgot your password?') }}</a>
        </div>
        <button type="submit" class="btn btn-primary w-full">{{ __('Sign in') }}</button>
    </form>

    @if (config('erp.allow_registration'))
        <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
            {{ __('New to ASAB SOFT?') }}
            <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-400">{{ __('Create a factory account') }}</a>
        </p>
    @endif
</x-layouts.guest>
