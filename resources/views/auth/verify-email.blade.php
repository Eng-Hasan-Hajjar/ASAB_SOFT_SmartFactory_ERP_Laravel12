<x-layouts.guest>
    <div class="mb-4 grid size-12 place-items-center rounded-xl bg-brand-100 text-brand-700 dark:bg-brand-950 dark:text-brand-300"><x-icon name="mail" class="size-6" /></div>
    <h1 class="text-2xl font-bold">{{ __('Verify your email') }}</h1>
    <p class="mt-2 mb-6 text-sm text-slate-500 dark:text-slate-400">{{ __('We sent a verification link to :email. Open it to activate your account.', ['email' => auth()->user()->email]) }}</p>
    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
    @endif
    <div class="flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button type="submit" class="btn btn-primary">{{ __('Resend verification email') }}</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-ghost">{{ __('Log out') }}</button></form>
    </div>
</x-layouts.guest>
