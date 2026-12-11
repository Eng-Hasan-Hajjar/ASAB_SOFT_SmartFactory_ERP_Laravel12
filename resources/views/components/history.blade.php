@props(['entries'])
{{-- Change log of a record (from the audit trail). --}}
<section class="card" aria-labelledby="hist-{{ $id = uniqid() }}">
    <h2 id="hist-{{ $id }}" class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Change history') }}</h2>
    <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
        @forelse ($entries as $log)
            <li class="p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-medium">{{ __('audit.'.$log->event) }}</span>
                    <time class="text-xs text-slate-400" datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->diffForHumans() }} · {{ $log->user?->name ?? __('System') }}</time>
                </div>
                @if ($log->new_values)
                    <div class="mt-1 text-xs text-slate-500" dir="ltr">{{ collect($log->new_values)->keys()->take(8)->implode(', ') }}</div>
                @endif
            </li>
        @empty
            <li><x-empty icon="clipboard" :message="__('No changes recorded yet.')" /></li>
        @endforelse
    </ul>
</section>
