@php
    $start = $month->copy()->startOfMonth();
    $offset = ($start->dayOfWeek + 1) % 7; // weeks start on Saturday
    $daysInMonth = $month->daysInMonth;
@endphp
<x-layouts.app :title="__('Leave calendar')">
    <x-breadcrumbs :items="[[__('Leave requests'), route('tenant.leaves.index')], [__('Leave calendar'), null]]" />
    <x-page-header :title="__('Leave calendar')" :subtitle="$month->locale(app()->getLocale())->translatedFormat('F Y')">
        <x-slot:actions>
            <a href="{{ route('tenant.leaves.calendar', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-secondary">‹ {{ __('Previous') }}</a>
            <a href="{{ route('tenant.leaves.calendar', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-secondary">{{ __('Next') }} ›</a>
        </x-slot:actions>
    </x-page-header>
    <div class="card overflow-x-auto p-4">
        <div class="grid min-w-[700px] grid-cols-7 gap-1 text-sm">
            @foreach ([6, 0, 1, 2, 3, 4, 5] as $d)<div class="p-2 text-center text-xs font-semibold text-slate-500">{{ \Illuminate\Support\Carbon::create(2023, 1, 1 + $d)->locale(app()->getLocale())->translatedFormat('D') }}</div>@endforeach
            @for ($i = 0; $i < $offset; $i++)<div></div>@endfor
            @for ($day = 1; $day <= $daysInMonth; $day++)
                @php $date = $start->copy()->day($day)->toDateString(); $items = $byDay[$date] ?? []; @endphp
                <div class="min-h-24 rounded-lg border border-slate-200 p-1.5 dark:border-slate-800 @if($date === today()->toDateString()) ring-2 ring-brand-400 @endif">
                    <div class="text-xs text-slate-500">{{ $day }}</div>
                    @foreach (array_slice($items, 0, 4) as $l)
                        <a href="{{ route('tenant.leaves.show', ['leaveRequest' => $l]) }}" class="mt-0.5 block truncate rounded px-1 text-[11px] {{ $l->status === 'pending' ? 'border border-dashed border-amber-400 text-amber-700 dark:text-amber-300' : 'text-white' }}"
                           @if($l->status !== 'pending') style="background: {{ $l->leaveType->color ?? '#0e7490' }}" @endif title="{{ $l->employee->displayName() }} — {{ $l->leaveType->displayName() }}">{{ $l->employee->displayName() }}</a>
                    @endforeach
                    @if (count($items) > 4)<div class="text-[10px] text-slate-400">+{{ count($items) - 4 }}</div>@endif
                </div>
            @endfor
        </div>
        <p class="mt-3 text-xs text-slate-500">{{ __('Solid: approved · Dashed: pending') }}</p>
    </div>
</x-layouts.app>
