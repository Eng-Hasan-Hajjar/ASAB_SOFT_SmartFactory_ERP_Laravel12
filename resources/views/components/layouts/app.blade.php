@props(['title' => null])
@php
    $tenant = $currentTenant ?? null;
    $user = auth()->user();
    $navGroups = \App\Support\Navigation::groups($tenant, $user);
    $otherTenants = $user ? $user->activeMemberships()->with('tenant')->get()->pluck('tenant') : collect();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Ui::dir() }}" class="{{ \App\Support\Ui::htmlClass() }} h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100" x-data="{ sidebar: false }">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 dark:focus:bg-slate-900">{{ __('Skip to content') }}</a>

{{-- Mobile backdrop --}}
<div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" @click="sidebar = false"></div>

{{-- Sidebar --}}
<aside class="fixed inset-y-0 start-0 z-40 flex w-72 -translate-x-full flex-col border-e border-slate-200 bg-white transition-transform rtl:translate-x-full lg:translate-x-0 rtl:lg:translate-x-0 dark:border-slate-800 dark:bg-slate-900"
       :class="sidebar && 'translate-x-0!'" aria-label="{{ __('Main navigation') }}">
    <div class="flex h-16 items-center gap-3 border-b border-slate-200 px-5 dark:border-slate-800">
        <x-logo class="size-8 text-brand-700 dark:text-brand-400" />
        <div class="leading-tight">
            <div class="font-bold">{{ config('erp.product.vendor') }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400">Smart Factory ERP</div>
        </div>
    </div>

    @if ($tenant)
        <div class="border-b border-slate-200 p-4 dark:border-slate-800" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center gap-3 rounded-xl bg-slate-100 p-3 text-start hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700" data-test="tenant-switcher">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-700 text-sm font-bold text-white">{{ mb_substr($tenant->displayName(), 0, 1) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold">{{ $tenant->displayName() }}</span>
                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ __('industry.'.$tenant->industry) }}</span>
                </span>
                <x-icon name="chevron-up-down" class="size-4 text-slate-400" />
            </button>
            <div x-cloak x-show="open" x-transition class="mt-2 space-y-1 rounded-xl border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                @foreach ($otherTenants as $t)
                    <a href="{{ route('tenant.dashboard', ['tenant' => $t->slug]) }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800 @if($t->is($tenant)) font-semibold text-brand-700 dark:text-brand-300 @endif">
                        <span class="truncate">{{ $t->displayName() }}</span>
                        @if ($t->is($tenant)) <x-icon name="check" class="size-4" /> @endif
                    </a>
                @endforeach
                <a href="{{ route('tenants.select') }}" class="block rounded-lg px-3 py-2 text-xs text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">{{ __('All my factories') }}</a>
            </div>
        </div>
    @endif

    <nav class="flex-1 overflow-y-auto p-4" aria-label="{{ __('Main navigation') }}">
        @foreach ($navGroups as $group)
            <div class="mb-4" data-test="nav-group">
                <div class="mb-1 px-3 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{{ $group['label'] }}</div>
                <ul class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        <li>
                            @if ($item['licensed'])
                                <a href="{{ route($item['route']) }}" @if($item['active']) aria-current="page" @endif
                                   class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ $item['active'] ? 'bg-brand-50 text-brand-800 dark:bg-brand-950 dark:text-brand-200' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                                    <x-icon :name="$item['icon']" class="size-5 shrink-0" /> {{ $item['label'] }}
                                </a>
                            @else
                                <span class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-400 dark:text-slate-500" title="{{ __('Not included in your licence') }}" data-test="nav-locked">
                                    <x-icon name="lock" class="size-5 shrink-0" /> {{ $item['label'] }}
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @if ($tenant)
            <div class="mb-4" x-data="{ open: false }">
                <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between px-3 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                    {{ __('Not available yet') }} <x-icon name="chevron-up-down" class="size-3" />
                </button>
                <ul x-show="open" x-cloak class="mt-1 space-y-0.5">
                    @foreach (\App\Support\Navigation::upcoming() as $m)
                        <li class="flex items-center justify-between gap-2 rounded-lg px-3 py-1.5 text-xs text-slate-400 dark:text-slate-500" aria-disabled="true">
                            <span>{{ $m['label'] }}</span><span class="shrink-0">{{ __('Phase :n', ['n' => $m['phase']]) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($user?->isPlatformAdmin())
            <div class="pt-2 pb-1 ps-3 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{{ __('ASAB SOFT platform') }}</div>
            <a href="{{ route('platform.tenants.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('platform.*') ? 'bg-brand-50 text-brand-800 dark:bg-brand-950 dark:text-brand-200' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <x-icon name="building" class="size-5" /> {{ __('Factories & licences') }}
            </a>
        @endif
    </nav>

    <div class="border-t border-slate-200 p-4 text-xs text-slate-400 dark:border-slate-800">v{{ config('erp.product.version') }}</div>
</aside>

<div class="lg:ps-72">
    {{-- Top bar --}}
    <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 dark:border-slate-800 dark:bg-slate-900/80">
        <button type="button" class="btn btn-ghost p-2 lg:hidden" @click="sidebar = true" aria-label="{{ __('Open menu') }}">
            <x-icon name="menu" class="size-6" />
        </button>
        <div class="min-w-0 flex-1 truncate text-sm text-slate-500 dark:text-slate-400">
            @if ($tenant) {{ $tenant->displayName() }} @endif
        </div>
        @include('partials.preferences')
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" :aria-expanded="open" class="flex items-center gap-2 rounded-full p-1 hover:bg-slate-100 dark:hover:bg-slate-800" data-test="user-menu">
                <span class="grid size-8 place-items-center rounded-full bg-slate-800 text-xs font-bold text-white dark:bg-slate-700">{{ $user?->initials() }}</span>
                <span class="hidden text-sm font-medium sm:block">{{ $user?->name }}</span>
            </button>
            <div x-cloak x-show="open" x-transition class="absolute end-0 z-50 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                <div class="truncate px-3 py-2 text-xs text-slate-500 dark:text-slate-400">{{ $user?->email }}</div>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="user" class="size-4" /> {{ __('My profile') }}</a>
                <a href="{{ route('tenants.select') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="building" class="size-4" /> {{ __('My factories') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950"><x-icon name="logout" class="size-4" /> {{ __('Log out') }}</button>
                </form>
            </div>
        </div>
    </header>

    <main id="main" class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
        <x-flash />
        <x-toast />
        {{ $slot }}
    </main>
</div>
</body>
</html>
