<x-layouts.app :title="__('Leave request')">
    <x-breadcrumbs :items="[[__('Leave requests'), route('tenant.leaves.index')], [$leave->employee->displayName(), null]]" />
    <x-page-header :title="$leave->leaveType->displayName().' · '.$leave->employee->displayName()" :subtitle="$leave->start_date->format('Y-m-d').' → '.$leave->end_date->format('Y-m-d').' ('.(float) $leave->days.' '.__('days').')'">
        <x-slot:actions>
            @can('decide', $leave)
                <x-confirm :action="route('tenant.leaves.approve', ['leaveRequest' => $leave])" method="PATCH" variant="primary" :label="__('Approve')" icon="check" button-class="btn btn-primary" :title="__('Approve this leave?')">
                    <x-textarea name="decision_note" :label="__('Note (optional)')" rows="2" />
                </x-confirm>
                <x-confirm :action="route('tenant.leaves.reject', ['leaveRequest' => $leave])" method="PATCH" :label="__('Reject')" icon="x" :title="__('Reject this leave?')">
                    <x-textarea name="decision_note" :label="__('Reason for rejection')" rows="2" required />
                </x-confirm>
            @endcan
            @can('cancel', $leave)
                <x-confirm :action="route('tenant.leaves.cancel', ['leaveRequest' => $leave])" method="PATCH" :label="__('Cancel request')" button-class="btn btn-secondary">
                    <x-textarea name="note" :label="__('Note (optional)')" rows="2" />
                </x-confirm>
            @endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-status-badge :status="$leave->status" group="leave_status" /></dd></div>
                <div><dt class="text-slate-500">{{ __('Unit') }}</dt><dd>{{ $leave->employee->orgUnit?->displayName() ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">{{ __('Requested by') }}</dt><dd>{{ $leave->requester?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">{{ __('Decided by') }}</dt><dd>{{ $leave->decider?->name ?? '—' }} @if($leave->decided_at)<span class="text-xs text-slate-400">{{ $leave->decided_at->format('Y-m-d H:i') }}</span>@endif</dd></div>
                @if ($balance)<div><dt class="text-slate-500">{{ __('Remaining balance') }}</dt><dd class="font-semibold tabular-nums">{{ $balance->remaining() }}</dd></div>@endif
                <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Reason') }}</dt><dd class="whitespace-pre-line">{{ $leave->reason ?: '—' }}</dd></div>
                @if ($leave->decision_note)<div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Decision note') }}</dt><dd class="whitespace-pre-line">{{ $leave->decision_note }}</dd></div>@endif
            </dl>
        </section>
        <section class="card">
            <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Approval history') }}</h2>
            <ol class="space-y-3 p-4 text-sm">
                @foreach ($leave->actions as $a)
                    <li class="border-s-2 border-brand-300 ps-3" data-test="leave-action">
                        <div class="font-medium">{{ __('leave_action.'.$a->action) }}</div>
                        <div class="text-xs text-slate-500">{{ $a->user?->name }} · {{ $a->created_at->format('Y-m-d H:i') }}</div>
                        @if ($a->note)<p class="mt-1">{{ $a->note }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.app>
