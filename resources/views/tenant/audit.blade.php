<x-layouts.app :title="__('Audit log')">
    <x-page-header :title="__('Audit log')" :subtitle="__('Append-only record of changes in this factory. Entries cannot be edited or deleted.')" />
    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-4 sm:items-end" role="search">
        <x-input name="event" :label="__('Event')" :value="$event" placeholder="membership." dir="ltr" />
        <x-input name="from" type="date" :label="__('From')" :value="request('from')" />
        <x-input name="to" type="date" :label="__('To')" :value="request('to')" />
        <button class="btn btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th scope="col">{{ __('Time') }}</th><th scope="col">{{ __('Event') }}</th><th scope="col">{{ __('User') }}</th><th scope="col">{{ __('Changes') }}</th><th scope="col">IP</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($logs as $log)
                        <tr data-test="audit-row">
                            <td class="whitespace-nowrap text-xs" dir="ltr">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td><div class="font-medium">{{ __('audit.'.$log->event) }}</div><code class="text-xs text-slate-400" dir="ltr">{{ $log->event }}@if($log->auditable_id) #{{ $log->auditable_id }}@endif</code></td>
                            <td>{{ $log->user?->name ?? __('System') }}</td>
                            <td class="max-w-md">
                                @if ($log->new_values || $log->old_values)
                                    <details class="text-xs"><summary class="cursor-pointer text-brand-700 dark:text-brand-400">{{ __('Show') }}</summary>
                                        <dl class="mt-2 space-y-1" dir="ltr">
                                            @php $masked = $sensitive[$log->auditable_type] ?? []; @endphp
                                            @foreach (array_unique(array_merge(array_keys($log->old_values ?? []), array_keys($log->new_values ?? []))) as $field)
                                                @if (in_array($field, $masked, true))
                                                    <div><dt class="inline font-semibold">{{ $field }}:</dt> <dd class="inline text-slate-400" data-test="masked">•••• {{ __('(requires salary permission)') }}</dd></div>
                                                    @continue
                                                @endif
                                                <div><dt class="inline font-semibold">{{ $field }}:</dt>
                                                    <dd class="inline"><span class="text-rose-600 line-through">{{ json_encode($log->old_values[$field] ?? null, JSON_UNESCAPED_UNICODE) }}</span> → <span class="text-emerald-700 dark:text-emerald-400">{{ json_encode($log->new_values[$field] ?? null, JSON_UNESCAPED_UNICODE) }}</span></dd></div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @else — @endif
                            </td>
                            <td class="text-xs" dir="ltr">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="clipboard" :message="__('No audit entries found.')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $logs->links() }}</div>@endif
    </div>
</x-layouts.app>
