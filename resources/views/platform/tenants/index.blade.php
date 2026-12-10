<x-layouts.app :title="__('Factories')">
    <x-page-header :title="__('Factories')" :subtitle="__('All subscribing factories on the platform (ASAB SOFT operators only).')">
        <x-slot:actions><a href="{{ route('platform.tenants.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New factory') }}</a></x-slot:actions>
    </x-page-header>
    <form method="GET" class="card mb-4 flex gap-3 p-4" role="search">
        <x-input name="q" :value="$search" :placeholder="__('Search')" class="flex-1" />
        <button class="btn btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th scope="col">{{ __('Factory') }}</th><th scope="col">{{ __('Industry') }}</th><th scope="col">{{ __('Members') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($tenants as $t)
                    <tr data-test="tenant-row">
                        <td><div class="font-medium">{{ $t->displayName() }}</div><code class="text-xs text-slate-400" dir="ltr">/f/{{ $t->slug }}</code></td>
                        <td>{{ __('industry.'.$t->industry) }}</td>
                        <td class="tabular-nums">{{ $t->memberships_count }}</td>
                        <td><x-badge :color="$t->isActive() ? 'green' : 'red'">{{ __('status.'.$t->status) }}</x-badge></td>
                        <td><div class="flex justify-end gap-1">
                            <a href="{{ route('platform.tenants.edit', ['platformTenant' => $t]) }}" class="btn btn-ghost p-2"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>
                            <form method="POST" action="{{ route('platform.tenants.status', ['platformTenant' => $t]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $t->isActive() ? 'suspended' : 'active' }}">
                                <button class="btn btn-ghost p-2" title="{{ $t->isActive() ? __('Suspend') : __('Reactivate') }}"><x-icon :name="$t->isActive() ? 'pause' : 'play'" class="size-4" /><span class="sr-only">{{ $t->isActive() ? __('Suspend') : __('Reactivate') }}</span></button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="building" :message="__('No factories yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tenants->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $tenants->links() }}</div>@endif
    </div>
</x-layouts.app>
