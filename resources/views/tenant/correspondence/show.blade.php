@php
    $actionIcons = ['register' => 'check', 'receive' => 'check', 'start' => 'play', 'await_reply' => 'clock', 'close' => 'lock', 'archive' => 'archive', 'reopen' => 'refresh'];
@endphp
<x-layouts.app :title="$item->reference_no">
    <x-breadcrumbs :items="[[__('Correspondence'), route('tenant.correspondence.index')], [$item->reference_no, null]]" />
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm font-semibold text-brand-700 dark:text-brand-400" dir="ltr">{{ $item->reference_no }}</span>
                <x-status-badge :status="$item->status" group="corr_status" />
                <x-status-badge :status="$item->confidentiality" group="confidentiality" />
                <x-status-badge :status="$item->priority" group="priority" />
                @if ($item->isOverdue())<x-badge color="red">{{ __('Overdue') }}</x-badge>@endif
            </div>
            <h1 class="mt-2 text-2xl font-bold">{{ $item->title }}</h1>
            <p class="text-sm text-slate-500">{{ __('corr_type.'.$item->type) }} · {{ $item->correspondence_date->format('Y-m-d') }} @if($item->due_date) · {{ __('Due') }} {{ $item->due_date->format('Y-m-d') }} @endif</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($actionsAllowed as $action)
                <x-confirm :action="route('tenant.correspondence.transition', ['correspondence' => $item])" variant="primary" :label="__('corr_action.'.$action)" :icon="$actionIcons[$action] ?? null"
                           button-class="btn btn-secondary" :fields="['action' => $action]" :title="__('corr_action.'.$action)">
                    <x-textarea name="note" :label="__('Note (optional)')" rows="2" />
                </x-confirm>
            @endforeach
            @if ($canEdit)<a href="{{ route('tenant.correspondence.edit', ['correspondence' => $item]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>@endif
            @can('create', App\Models\Correspondence::class)<a href="{{ route('tenant.correspondence.create', ['parent' => $item->id]) }}" class="btn btn-secondary"><x-icon name="reply" class="size-4" /> {{ __('Related correspondence') }}</a>@endcan
            <a href="{{ route('tenant.correspondence.print', ['correspondence' => $item]) }}" target="_blank" class="btn btn-secondary"><x-icon name="printer" class="size-4" /> {{ __('Print') }}</a>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-5">
                <dl class="mb-4 grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">{{ __('Sender') }}</dt><dd class="font-medium">{{ $item->sender_name ?? $item->senderUnit?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Recipient') }}</dt><dd class="font-medium">{{ $item->recipient_name ?? $item->recipientUnit?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Received date') }}</dt><dd>{{ $item->received_date?->format('Y-m-d') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Responsible department') }}</dt><dd>{{ $item->responsibleUnit?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Responsible employee') }}</dt><dd>{{ $item->responsibleEmployee?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('External reference no.') }}</dt><dd dir="ltr">{{ $item->external_reference ?? '—' }}</dd></div>
                    <div class="sm:col-span-3"><dt class="text-slate-500">{{ __('Subject') }}</dt><dd>{{ $item->subject ?? '—' }}</dd></div>
                    @if ($item->keywords)<div class="sm:col-span-3"><dt class="text-slate-500">{{ __('Keywords') }}</dt><dd class="flex flex-wrap gap-1">@foreach (array_filter(array_map('trim', explode(',', $item->keywords))) as $k)<x-badge>{{ $k }}</x-badge>@endforeach</dd></div>@endif
                </dl>
                <div class="whitespace-pre-line rounded-lg bg-slate-50 p-4 text-sm leading-7 dark:bg-slate-800/50" dir="auto">{{ $item->body ?: __('No content.') }}</div>
                @if ($item->notes)<p class="mt-3 text-sm text-slate-500">{{ __('Notes') }}: {{ $item->notes }}</p>@endif
            </section>

            <x-attachments :items="$item->attachments" :upload-action="($canEdit || $canNote) ? route('tenant.correspondence.attach', ['correspondence' => $item]) : null" />

            @if ($canReply)
                <form method="POST" action="{{ route('tenant.correspondence.reply', ['correspondence' => $item]) }}" enctype="multipart/form-data" class="card space-y-3 p-5">
                    @csrf
                    <h2 class="font-semibold">{{ __('Add reply') }}</h2>
                    <x-textarea name="body" :label="__('Reply')" rows="4" required />
                    <input type="file" name="files[]" multiple class="form-input" accept=".{{ implode(',.', config('erp.attachments.extensions')) }}">
                    <button class="btn btn-primary"><x-icon name="reply" class="size-4" /> {{ __('Record reply') }}</button>
                </form>
            @endif

            <section class="card" aria-labelledby="timeline">
                <h2 id="timeline" class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Timeline') }}</h2>
                <ol class="space-y-4 p-5">
                    @foreach ($item->actions->reverse() as $a)
                        <li class="relative border-s-2 border-slate-200 ps-4 dark:border-slate-700" data-test="timeline-entry">
                            <span class="absolute -start-[7px] top-1 size-3 rounded-full {{ $a->action === 'reply' ? 'bg-emerald-500' : 'bg-brand-500' }}"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span class="font-medium">{{ __('corr_action.'.$a->action) }} @if($a->to_status && $a->from_status !== $a->to_status)<span class="text-xs text-slate-500">→ {{ __('corr_status.'.$a->to_status) }}</span>@endif</span>
                                <time class="text-xs text-slate-400">{{ $a->user?->name }} · {{ $a->created_at->format('Y-m-d H:i') }}</time>
                            </div>
                            @if ($a->body)<p class="mt-1 whitespace-pre-line text-sm" dir="auto">{{ $a->body }}</p>@endif
                        </li>
                    @endforeach
                </ol>
                @if ($canNote)
                    <form method="POST" action="{{ route('tenant.correspondence.note', ['correspondence' => $item]) }}" class="flex flex-col gap-2 border-t border-slate-200 p-4 sm:flex-row sm:items-end dark:border-slate-800">
                        @csrf
                        <x-input name="body" :label="__('Follow-up note')" class="flex-1" />
                        <button class="btn btn-secondary">{{ __('Add note') }}</button>
                    </form>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Assignments') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($item->assignments as $as)
                        <li class="p-4" data-test="assignment">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $as->employee?->displayName() ?? $as->orgUnit?->displayName() }} @if($as->employee && $as->orgUnit)<span class="text-xs text-slate-500">({{ $as->orgUnit->displayName() }})</span>@endif</span>
                                <x-status-badge :status="$as->status" group="assign_status" />
                            </div>
                            <div class="mt-1 text-xs text-slate-500">{{ __('By') }} {{ $as->assigner?->name }} · {{ $as->created_at->format('Y-m-d') }} @if($as->due_date) · {{ __('Due') }} {{ $as->due_date->format('Y-m-d') }} @endif</div>
                            @if ($as->received_at)<div class="text-xs text-emerald-700 dark:text-emerald-400">{{ __('Receipt confirmed by :name on :date', ['name' => $as->receiver?->name, 'date' => $as->received_at->format('Y-m-d H:i')]) }}</div>@endif
                            @if ($as->instructions)<p class="mt-1">{{ $as->instructions }}</p>@endif
                        </li>
                    @empty
                        <li><x-empty icon="users" :message="__('Not assigned yet.')" /></li>
                    @endforelse
                </ul>
                @if ($canAssign)
                    <form method="POST" action="{{ route('tenant.correspondence.assign', ['correspondence' => $item]) }}" class="space-y-3 border-t border-slate-200 p-4 dark:border-slate-800">
                        @csrf
                        <h3 class="text-sm font-semibold">{{ __('Assign / re-assign') }}</h3>
                        <x-select name="org_unit_id" :label="__('Department')" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
                        <x-select name="employee_id" :label="__('Employee')" :placeholder="__('— None —')" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->displayName()])->all()" />
                        <x-input name="due_date" type="date" :label="__('Reply due date')" />
                        <x-textarea name="instructions" :label="__('Instructions')" rows="2" />
                        @if ($item->assignments->whereIn('status', ['pending', 'received'])->isNotEmpty())
                            <x-checkbox name="replace" :label="__('Replace the current assignment (re-assign)')" />
                        @endif
                        <button class="btn btn-primary w-full">{{ __('Assign') }}</button>
                    </form>
                @endif
            </section>

            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Related correspondence') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($related as $r)
                        <li class="p-4"><a href="{{ route('tenant.correspondence.show', ['correspondence' => $r]) }}" class="font-mono text-xs text-brand-700" dir="ltr">{{ $r->reference_no }}</a> <span>{{ $r->title }}</span></li>
                    @empty
                        <li class="p-4 text-slate-500">—</li>
                    @endforelse
                </ul>
                @if ($canEdit)
                    <form method="POST" action="{{ route('tenant.correspondence.link', ['correspondence' => $item]) }}" class="flex items-end gap-2 border-t border-slate-200 p-4 dark:border-slate-800">
                        @csrf
                        <x-input name="related_reference" :label="__('Link by reference no.')" class="flex-1" dir="ltr" />
                        <button class="btn btn-secondary"><x-icon name="link" class="size-4" /></button>
                    </form>
                @endif
            </section>
            <p class="text-xs text-slate-500">{{ __('Created by :name', ['name' => $item->creator?->name ?? '—']) }}</p>
        </div>
    </div>
</x-layouts.app>
