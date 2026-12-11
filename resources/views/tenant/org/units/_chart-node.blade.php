<li role="treeitem" x-data="{ open: true }" :aria-expanded="open" @expand="open = true" @collapse="open = false"
    data-search="{{ mb_strtolower(implode(' ', array_filter([$node['name'], $node['code'], $node['manager'], implode(' ', $node['positions'])]))) }}">
    <div>
        <div class="flex items-start gap-2">
            @if ($node['children'])
                <button type="button" class="mt-3 grid size-6 shrink-0 place-items-center rounded border border-slate-200 text-slate-500 hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                        @click="open = !open" :aria-label="open ? @js(__('Collapse')) : @js(__('Expand'))"><span x-text="open ? '−' : '+'">−</span></button>
            @else
                <span class="mt-3 size-6 shrink-0"></span>
            @endif
            <a href="{{ $node['url'] }}" class="block min-w-64 flex-1 rounded-xl border border-slate-200 bg-white p-3 hover:border-brand-400 dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold">{{ $node['name'] }}</span>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $node['type'] }}</span>
                </div>
                <div class="mt-1 flex flex-wrap gap-x-4 text-xs text-slate-500">
                    @if ($node['manager'])<span>{{ __('Manager') }}: {{ $node['manager'] }}</span>@endif
                    <span>{{ __('Employees') }}: {{ $node['employees'] }}</span>
                </div>
                @if ($node['positions'])
                    <div class="mt-1 flex flex-wrap gap-1">
                        @foreach ($node['positions'] as $p)<span class="rounded bg-brand-50 px-1.5 py-0.5 text-[11px] text-brand-800 dark:bg-brand-950 dark:text-brand-200">{{ $p }}</span>@endforeach
                    </div>
                @endif
            </a>
        </div>
        @if ($node['children'])
            <ul x-show="open" role="group" class="ms-8 mt-2 space-y-2 border-s border-dashed border-slate-300 ps-4 dark:border-slate-700">
                @foreach ($node['children'] as $child)
                    @include('tenant.org.units._chart-node', ['node' => $child])
                @endforeach
            </ul>
        @endif
    </div>
</li>
