{{-- Language + theme switchers (used in app & guest layouts) --}}
<div class="flex items-center gap-1">
    <form method="POST" action="{{ route('preferences.locale', \App\Support\Ui::otherLocale()) }}">
        @csrf
        <button type="submit" class="btn btn-ghost px-2.5 py-1.5" title="{{ __('Change language') }}" data-test="locale-switch">
            <x-icon name="language" class="size-5" />
            <span class="text-xs font-semibold">{{ config('erp.locales.'.\App\Support\Ui::otherLocale().'.name') }}</span>
        </button>
    </form>

    <div x-data="themeSwitcher(@js(\App\Support\Ui::theme()))" class="relative" @click.outside="open = false" x-init="open = false">
        <button type="button" class="btn btn-ghost px-2.5 py-1.5" @click="open = !open" :aria-expanded="open" aria-haspopup="menu" title="{{ __('Theme') }}">
            <x-icon name="sun" class="size-5 dark:hidden" />
            <x-icon name="moon" class="hidden size-5 dark:block" />
            <span class="sr-only">{{ __('Theme') }}</span>
        </button>
        <div x-cloak x-show="open" x-transition role="menu"
             class="absolute end-0 z-50 mt-2 w-40 rounded-xl border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-700 dark:bg-slate-900">
            @foreach (['light' => 'sun', 'dark' => 'moon', 'system' => 'monitor'] as $value => $icon)
                <button type="button" role="menuitemradio" :aria-checked="theme === '{{ $value }}'"
                        @click="set('{{ $value }}'); open = false"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        :class="theme === '{{ $value }}' && 'bg-brand-50 text-brand-800 dark:bg-brand-950 dark:text-brand-200'">
                    <x-icon :name="$icon" class="size-4" /> {{ __('theme.'.$value) }}
                </button>
            @endforeach
        </div>
    </div>
</div>
