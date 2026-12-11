@props(['items' => []])
{{-- items: [[label, url|null], ...]; the factory dashboard is prepended automatically --}}
<nav aria-label="{{ __('Breadcrumb') }}" class="mb-3 text-sm text-slate-500 dark:text-slate-400">
    <ol class="flex flex-wrap items-center gap-1">
        @if (isset($currentTenant) && $currentTenant)
            <li><a href="{{ route('tenant.dashboard') }}" class="hover:text-brand-700 dark:hover:text-brand-300">{{ __('Dashboard') }}</a></li>
        @endif
        @foreach ($items as [$label, $url])
            <li class="flex items-center gap-1">
                <span aria-hidden="true" class="text-slate-300 rtl:rotate-180 dark:text-slate-600">›</span>
                @if ($url && ! $loop->last)
                    <a href="{{ $url }}" class="hover:text-brand-700 dark:hover:text-brand-300">{{ $label }}</a>
                @else
                    <span @if($loop->last) aria-current="page" class="font-medium text-slate-700 dark:text-slate-200" @endif>{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
