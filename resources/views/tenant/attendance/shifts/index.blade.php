<x-layouts.app :title="__('Shifts')">
    <x-breadcrumbs :items="[[__('Shifts'), null]]" />
    <x-page-header :title="__('Shifts')" :subtitle="__('Morning, evening, night and custom shifts. Night shifts may end after midnight.')">
        <x-slot:actions>
            <a href="{{ route('tenant.roster') }}" class="btn btn-secondary"><x-icon name="calendar" class="size-4" /> {{ __('Shift roster') }}</a>
            @can('create', App\Models\Shift::class)<a href="{{ route('tenant.shifts.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New shift') }}</a>@endcan
        </x-slot:actions>
    </x-page-header>
    <x-list-filters />
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($shifts as $s)
            <div class="card p-5" data-test="shift-card" @if($s->color) style="border-inline-start: 4px solid {{ $s->color }}" @endif>
                <div class="flex items-start justify-between">
                    <div><h2 class="font-semibold">{{ $s->displayName() }}</h2><code class="text-xs text-slate-400" dir="ltr">{{ $s->code }}</code></div>
                    @if($s->trashed())<x-badge>{{ __('Archived') }}</x-badge>@else<x-badge :color="$s->is_active ? 'green' : 'slate'">{{ __('shift_kind.'.$s->kind) }}</x-badge>@endif
                </div>
                <p class="mt-3 text-lg font-semibold tabular-nums" dir="ltr">{{ substr($s->start_time, 0, 5) }} → {{ substr($s->end_time, 0, 5) }} @if($s->crossesMidnight())<span class="text-xs font-normal text-amber-600">(+1 {{ __('day') }})</span>@endif</p>
                <p class="mt-1 text-xs text-slate-500">{{ __('Break') }}: {{ $s->break_minutes }} {{ __('min') }} · {{ __('Grace') }}: {{ $s->grace_minutes }} {{ __('min') }} · {{ __('Net') }}: {{ round($s->plannedMinutes() / 60, 2) }} {{ __('h') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ collect($s->work_days)->map(fn ($d) => \Illuminate\Support\Carbon::create(2023, 1, 1 + $d)->locale(app()->getLocale())->translatedFormat('D'))->implode(' · ') }}</p>
                <div class="mt-4 flex flex-wrap gap-1">
                    @if ($s->trashed())
                        @can('restore', $s)<x-confirm :action="route('tenant.shifts.restore', ['shift' => $s->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-1" />@endcan
                    @else
                        @can('update', $s)
                            <a href="{{ route('tenant.shifts.edit', ['shift' => $s]) }}" class="btn btn-secondary px-3 py-1.5">{{ __('Edit') }}</a>
                            <x-confirm :action="route('tenant.shifts.toggle', ['shift' => $s])" method="PATCH" variant="primary" :label="$s->is_active ? __('Deactivate') : __('Activate')" button-class="btn btn-ghost px-2 py-1" />
                            <x-confirm :action="route('tenant.shifts.destroy', ['shift' => $s])" method="DELETE" :label="__('Archive')" button-class="btn btn-ghost px-2 py-1 text-rose-600" />
                        @endcan
                    @endif
                </div>
            </div>
        @empty
            <div class="card md:col-span-2 xl:col-span-3"><x-empty icon="clock" :message="__('No shifts defined yet.')" /></div>
        @endforelse
    </div>
</x-layouts.app>
