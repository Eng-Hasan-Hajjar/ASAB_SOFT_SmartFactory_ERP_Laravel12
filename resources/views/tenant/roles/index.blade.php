<x-layouts.app :title="__('Roles & permissions')">
    <x-page-header :title="__('Roles & permissions')" :subtitle="__('Roles belong to this factory only. Members get the union of their roles’ permissions.')">
        <x-slot:actions>
            @can('create', App\Models\Role::class)
                <a href="{{ route('tenant.roles.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New role') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            <div class="card flex flex-col p-5" data-test="role-card">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-semibold">{{ $role->displayName() }}</h2>
                        <code class="text-xs text-slate-500" dir="ltr">{{ $role->key }}</code>
                    </div>
                    @if ($role->is_system)<x-badge color="brand"><x-icon name="lock" class="size-3" /> {{ __('System') }}</x-badge>@endif
                </div>
                @if ($role->description)<p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $role->description }}</p>@endif
                <div class="mt-4 flex gap-4 text-sm text-slate-600 dark:text-slate-300">
                    <span>{{ trans_choice('{0} No permissions|{1} :count permission|[2,*] :count permissions', $role->is_system ? count(app(App\Services\PermissionRegistry::class)->all()) : $role->permissions_count) }}</span>
                    <span>{{ trans_choice('{0} No members|{1} :count member|[2,*] :count members', $role->memberships_count) }}</span>
                </div>
                <div class="mt-auto flex gap-2 pt-4">
                    @can('update', $role)<a href="{{ route('tenant.roles.edit', ['role' => $role]) }}" class="btn btn-secondary px-3 py-1.5"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>@endcan
                    @can('delete', $role)
                        <form method="POST" action="{{ route('tenant.roles.destroy', ['role' => $role]) }}" onsubmit="return confirm(@js(__('Delete this role?')))">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost px-3 py-1.5 text-rose-600"><x-icon name="trash" class="size-4" /> {{ __('Delete') }}</button>
                        </form>
                    @endcan
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.app>
