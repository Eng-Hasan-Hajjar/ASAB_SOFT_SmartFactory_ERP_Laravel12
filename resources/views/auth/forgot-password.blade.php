<x-layouts.guest>
    <h1 class="text-2xl font-bold">{{ __('Reset your password') }}</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500 dark:text-slate-400">{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>
    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf
        <x-input name="email" type="email" :label="__('Email')" required autofocus dir="ltr" />
        <button type="submit" class="btn btn-primary w-full">{{ __('Email password reset link') }}</button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-400">{{ __('Back to sign in') }}</a></p>
</x-layouts.guest>
