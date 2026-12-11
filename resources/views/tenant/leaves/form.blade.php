<x-layouts.app :title="__('Request leave')">
    <x-breadcrumbs :items="[[__('Leave requests'), route('tenant.leaves.index')], [__('Request leave'), null]]" />
    <x-page-header :title="__('Request leave')" />
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('tenant.leaves.store') }}" class="card space-y-4 p-6 lg:col-span-2" novalidate>
            @csrf
            @if ($employees->isNotEmpty())
                <x-select name="employee_id" :label="__('Employee')" :value="$me?->id" :placeholder="__('Select…')" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->employee_no.' · '.$e->displayName()])->all()" />
            @endif
            <x-select name="leave_type_id" :label="__('Leave type')" :placeholder="__('Select…')" :options="$types->mapWithKeys(fn ($t) => [$t->id => $t->displayName()])->all()" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="start_date" type="date" :label="__('From')" required />
                <x-input name="end_date" type="date" :label="__('To')" required />
            </div>
            <x-textarea name="reason" :label="__('Reason')" rows="3" />
            <p class="text-xs text-slate-500">{{ __('Days are counted on your working days. Overlapping requests and insufficient balances are refused.') }}</p>
            <div class="flex gap-2"><button class="btn btn-primary">{{ __('Submit request') }}</button><a href="{{ route('tenant.leaves.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
        </form>
        @if ($balances->isNotEmpty())
            <section class="card p-5">
                <h2 class="mb-3 font-semibold">{{ __('My balances :year', ['year' => today()->year]) }}</h2>
                <ul class="space-y-2 text-sm">@foreach ($balances as $b)<li class="flex justify-between"><span>{{ $b->leaveType->displayName() }}</span><span class="font-semibold tabular-nums">{{ $b->remaining() }}</span></li>@endforeach</ul>
            </section>
        @endif
    </div>
</x-layouts.app>
