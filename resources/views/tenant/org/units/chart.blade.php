<x-layouts.app :title="__('Organizational chart')">
    <x-breadcrumbs :items="[[__('Departments & units'), route('tenant.org-units.index')], [__('Organizational chart'), null]]" />
    <x-page-header :title="__('Organizational chart')" :subtitle="__('Expand, collapse and search the structure. Only active units are shown.')" />

    <div x-data="{
            q: '',
            filter() {
                const t = this.q.trim().toLowerCase();
                const visit = (li) => {
                    const own = (li.dataset.search || '').includes(t);
                    let child = false;
                    li.querySelectorAll(':scope > div > ul > li[data-search]').forEach(c => { if (visit(c)) child = true; });
                    const show = !t || own || child;
                    li.hidden = !show;
                    if (t && child) li.dispatchEvent(new CustomEvent('expand'));
                    return show;
                };
                this.$refs.tree.querySelectorAll(':scope > li[data-search]').forEach(visit);
            },
            all(v) { this.$refs.tree.querySelectorAll('li[data-search]').forEach(li => li.dispatchEvent(new CustomEvent(v ? 'expand' : 'collapse'))); }
         }" class="space-y-4">
        <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
            <label class="sr-only" for="chart-q">{{ __('Search') }}</label>
            <input id="chart-q" x-model="q" @input.debounce.200ms="filter()" type="search" class="form-input sm:max-w-sm" placeholder="{{ __('Search units, managers, positions') }}">
            <div class="flex gap-2">
                <button type="button" class="btn btn-secondary" @click="all(true)">{{ __('Expand all') }}</button>
                <button type="button" class="btn btn-secondary" @click="all(false)">{{ __('Collapse all') }}</button>
            </div>
        </div>

        <div class="card overflow-x-auto p-4">
            @if ($nodes === [])
                <x-empty icon="building" :message="__('No units yet.')" />
            @else
                <ul class="space-y-2" role="tree" x-ref="tree" data-test="org-chart">
                    @foreach ($nodes as $node)
                        @include('tenant.org.units._chart-node', ['node' => $node])
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-layouts.app>
