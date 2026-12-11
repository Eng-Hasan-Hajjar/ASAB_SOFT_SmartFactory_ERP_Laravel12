<x-layouts.app :title="__('Leave balances')">
    <x-breadcrumbs :items="[[__('Leave balances'), null]]" />
    <x-page-header :title="__('Leave balances')" :subtitle="__('Year :year — entitlement, carried over and used days.', ['year' => $year])" />
    <form method="GET" class="card mb-4 flex gap-3 p-4">
        <x-input name="q" :label="__('Search')" :value="request('q')" class="flex-1" />
        <x-input name="year" type="number" :label="__('Year')" :value="$year" class="w-28" />
        <button class="btn btn-secondary self-end">{{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Employee') }}</th>@foreach ($types as $t)<th>{{ $t->displayName() }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($employees as $e)
                    <tr><td class="whitespace-nowrap">{{ $e->displayName() }}</td>
                        @foreach ($types as $t)
                            @php $b = $balances[$e->id][$t->id] ?? null; @endphp
                            <td>@if ($b)
                                <div x-data="{ edit: false }">
                                    <button type="button" class="tabular-nums hover:text-brand-700" @click="edit = !edit" title="{{ __('Edit') }}">{{ $b->remaining() }} <span class="text-xs text-slate-400">/ {{ (float) $b->entitled_days + (float) $b->carried_days }}</span></button>
                                    <form x-show="edit" x-cloak method="POST" action="{{ route('tenant.leave-balances.update', ['leaveBalance' => $b]) }}" class="mt-1 flex items-end gap-1">
                                        @csrf @method('PUT')
                                        <label class="text-[10px]">{{ __('Entitled') }}<input name="entitled_days" type="number" step="0.5" min="0" value="{{ (float) $b->entitled_days }}" class="form-input w-16 px-1 py-0.5"></label>
                                        <label class="text-[10px]">{{ __('Carried') }}<input name="carried_days" type="number" step="0.5" min="0" value="{{ (float) $b->carried_days }}" class="form-input w-16 px-1 py-0.5"></label>
                                        <button class="btn btn-primary px-2 py-0.5 text-xs">{{ __('Save') }}</button>
                                    </form>
                                </div>
                            @endif</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ $types->count() + 1 }}"><x-empty icon="users" :message="__('No employees found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($employees->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $employees->links() }}</div>@endif
    </div>
</x-layouts.app>
