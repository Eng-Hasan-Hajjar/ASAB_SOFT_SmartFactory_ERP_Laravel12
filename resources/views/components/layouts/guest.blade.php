<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Ui::dir() }}" class="{{ \App\Support\Ui::htmlClass() }} h-full">
<head>
    @include('partials.head')
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
<div class="flex min-h-full">
    {{-- Brand panel --}}
    <aside class="relative hidden w-5/12 overflow-hidden bg-gradient-to-br from-brand-800 via-brand-900 to-slate-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="flex items-center gap-3">
            <x-logo class="size-10" />
            <div>
                <div class="text-lg font-bold">{{ config('erp.product.vendor') }}</div>
                <div class="text-xs text-brand-200">Smart Factory ERP</div>
            </div>
        </div>
        <div class="max-w-md space-y-4">
            <h2 class="text-3xl leading-tight font-bold">{{ __('One platform to run every factory you operate.') }}</h2>
            <p class="text-brand-100/90">{{ __('Multi-factory ERP: isolated data per factory, role-based access, full audit trail, Arabic & English.') }}</p>
            <ul class="space-y-2 text-sm text-brand-100">
                @foreach ([__('Strict data isolation between factories'), __('Granular roles & permissions'), __('Immutable audit log')] as $point)
                    <li class="flex items-center gap-2"><x-icon name="check" class="size-4 text-brand-300" /> {{ $point }}</li>
                @endforeach
            </ul>
        </div>
        <div class="text-xs text-brand-200/80">© {{ date('Y') }} {{ config('erp.product.vendor') }} · v{{ config('erp.product.version') }}</div>
        <svg class="pointer-events-none absolute -end-24 -bottom-24 size-96 text-white/5" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true"><path d="M20 180V90l40 25V90l40 25V90l40 25V40h40v140z"/></svg>
    </aside>

    <main class="flex flex-1 flex-col">
        <div class="flex items-center justify-between p-4 sm:p-6">
            <div class="flex items-center gap-2 lg:invisible">
                <x-logo class="size-8 text-brand-700 dark:text-brand-400" />
                <span class="font-bold">{{ config('erp.product.vendor') }}</span>
            </div>
            @include('partials.preferences')
        </div>
        <div class="flex flex-1 items-center justify-center px-4 pb-12 sm:px-6">
            <div class="w-full max-w-md">
                {{ $slot }}
            </div>
        </div>
    </main>
</div>
</body>
</html>
