<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Ui::dir() }}" class="{{ \App\Support\Ui::htmlClass() }} h-full">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · {{ config('erp.product.name') }}</title>
    <script>(function(){var t=@json(\App\Support\Ui::theme());if(t==='dark'||(t==='system'&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark');})();</script>
    {{-- Error pages must render even when the asset build is missing. --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="grid h-full place-items-center bg-slate-50 p-6 text-slate-900 dark:bg-slate-950 dark:text-slate-100" style="font-family: system-ui, sans-serif">
    <main class="max-w-md text-center">
        <p class="text-6xl font-extrabold text-brand-700 dark:text-brand-400" style="color:#0e7490">@yield('code')</p>
        <h1 class="mt-4 text-2xl font-bold">@yield('title')</h1>
        <p class="mt-2 text-slate-500 dark:text-slate-400">@yield('message')</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ url('/') }}" class="btn btn-primary">{{ __('Go to home') }}</a>
            <a href="javascript:history.back()" class="btn btn-secondary">{{ __('Go back') }}</a>
        </div>
        <p class="mt-10 text-xs text-slate-400">{{ config('erp.product.name') }}</p>
    </main>
</body>
</html>
