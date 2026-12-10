<x-layouts.app :title="__('My factories')">
    <x-page-header :title="__('My factories')" :subtitle="__('Choose the factory workspace you want to open.')" />
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($memberships as $m)
            <a href="{{ route('tenant.dashboard', ['tenant' => $m->tenant->slug]) }}" class="card group flex items-center gap-4 p-5 transition hover:border-brand-400 hover:shadow-md" data-test="tenant-card">
                <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand-700 text-lg font-bold text-white">{{ mb_substr($m->tenant->displayName(), 0, 1) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold">{{ $m->tenant->displayName() }}</span>
                    <span class="block text-xs text-slate-500">{{ __('industry.'.$m->tenant->industry) }} @if($m->is_owner) · {{ __('Owner') }} @endif</span>
                </span>
                <x-icon name="arrow" class="size-5 text-slate-400 transition group-hover:text-brand-600 rtl:rotate-180" />
            </a>
        @empty
            <div class="card sm:col-span-2 lg:col-span-3"><x-empty icon="building" :message="__('You are not a member of any active factory.')" /></div>
        @endforelse
    </div>
</x-layouts.app>
