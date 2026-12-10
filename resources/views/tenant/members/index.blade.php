<x-layouts.app :title="__('Members')">
    <x-page-header :title="__('Members')" :subtitle="__('People who can access this factory and their roles.')">
        <x-slot:actions>
            @can('create', App\Models\Membership::class)
                <a href="{{ route('tenant.members.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('Add member') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-end" role="search">
        <x-input name="q" :label="__('Search')" :value="$search" :placeholder="__('Name or email')" class="flex-1" />
        <x-select name="status" :label="__('Status')" :value="$status" :placeholder="__('All')" :options="['active' => __('status.active'), 'suspended' => __('status.suspended')]" class="sm:w-48" />
        <button class="btn btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Roles') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Joined') }}</th><th scope="col" class="text-end">{{ __('Actions') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($members as $member)
                        <tr data-test="member-row">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-200 text-xs font-bold dark:bg-slate-700">{{ $member->user->initials() }}</span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 font-medium text-slate-900 dark:text-white">{{ $member->user->name }} @if($member->is_owner)<x-badge color="brand">{{ __('Owner') }}</x-badge>@endif</div>
                                        <div class="truncate text-xs text-slate-500" dir="ltr">{{ $member->user->email }}</div>
                                        @if ($member->job_title)<div class="text-xs text-slate-500">{{ $member->job_title }}</div>@endif
                                    </div>
                                </div>
                            </td>
                            <td><div class="flex flex-wrap gap-1">@foreach ($member->roles as $role)<x-badge>{{ $role->displayName() }}</x-badge>@endforeach</div></td>
                            <td><x-badge :color="$member->isActive() ? 'green' : 'red'">{{ __('status.'.$member->status) }}</x-badge></td>
                            <td class="whitespace-nowrap text-xs">{{ $member->joined_at?->format('Y-m-d') }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    @can('update', $member)
                                        <a href="{{ route('tenant.members.edit', ['member' => $member]) }}" class="btn btn-ghost p-2" title="{{ __('Edit') }}"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>
                                    @endcan
                                    @can('suspend', $member)
                                        <form method="POST" action="{{ route($member->isActive() ? 'tenant.members.suspend' : 'tenant.members.activate', ['member' => $member]) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-ghost p-2" title="{{ $member->isActive() ? __('Suspend') : __('Reactivate') }}"><x-icon :name="$member->isActive() ? 'pause' : 'play'" class="size-4" /><span class="sr-only">{{ $member->isActive() ? __('Suspend') : __('Reactivate') }}</span></button>
                                        </form>
                                    @endcan
                                    @can('delete', $member)
                                        <form method="POST" action="{{ route('tenant.members.destroy', ['member' => $member]) }}" onsubmit="return confirm(@js(__('Remove this member from the factory?')))">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost p-2 text-rose-600" title="{{ __('Remove') }}"><x-icon name="trash" class="size-4" /><span class="sr-only">{{ __('Remove') }}</span></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="users" :message="__('No members match your filters.')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $members->links() }}</div>@endif
    </div>
</x-layouts.app>
