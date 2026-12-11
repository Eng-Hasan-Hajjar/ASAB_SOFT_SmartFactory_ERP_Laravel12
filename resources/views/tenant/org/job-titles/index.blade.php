<x-layouts.app :title="__('Job titles')">
    <x-breadcrumbs :items="[[__('Job titles'), null]]" />
    <x-page-header :title="__('Job titles')" :subtitle="__('Catalog of job titles used by positions and employees.')">
        <x-slot:actions>@can('create', App\Models\JobTitle::class)<a href="{{ route('tenant.job-titles.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New job title') }}</a>@endcan</x-slot:actions>
    </x-page-header>
    <x-list-filters />
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Employees') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($titles as $t)
                    <tr>
                        <td class="font-medium">{{ $t->displayName() }}</td><td dir="ltr">{{ $t->code ?? '—' }}</td><td>{{ $t->employees_count }}</td>
                        <td>@if($t->trashed())<x-badge>{{ __('Archived') }}</x-badge>@else<x-badge :color="$t->is_active ? 'green' : 'slate'">{{ $t->is_active ? __('Active') : __('Inactive') }}</x-badge>@endif</td>
                        <td><div class="flex justify-end gap-1">
                            @if ($t->trashed())
                                @can('restore', $t)<x-confirm :action="route('tenant.job-titles.restore', ['jobTitle' => $t->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-1" />@endcan
                            @else
                                @can('update', $t)
                                    <a href="{{ route('tenant.job-titles.edit', ['jobTitle' => $t]) }}" class="btn btn-ghost p-2"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>
                                    <x-confirm :action="route('tenant.job-titles.toggle', ['jobTitle' => $t])" method="PATCH" variant="primary" :label="$t->is_active ? __('Deactivate') : __('Activate')" button-class="btn btn-ghost px-2 py-1" />
                                    <x-confirm :action="route('tenant.job-titles.destroy', ['jobTitle' => $t])" method="DELETE" :label="__('Archive')" button-class="btn btn-ghost px-2 py-1 text-rose-600" />
                                @endcan
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="tag" :message="__('No job titles yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($titles->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $titles->links() }}</div>@endif
    </div>
</x-layouts.app>
