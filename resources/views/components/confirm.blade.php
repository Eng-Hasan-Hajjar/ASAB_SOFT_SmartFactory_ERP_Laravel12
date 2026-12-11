@props(['action', 'method' => 'POST', 'title' => null, 'message' => null, 'label', 'icon' => null, 'variant' => 'danger', 'buttonClass' => null, 'fields' => []])
{{-- Accessible confirmation dialog for impactful actions (archive, suspend, approve...). --}}
<div x-data="{ open: false }" class="inline">
    <button type="button" @click="open = true" class="{{ $buttonClass ?? 'btn btn-'.($variant === 'danger' ? 'danger' : 'secondary') }}">
        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif {{ $label }}
    </button>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-950/50 p-4" @keydown.escape.window="open = false" role="dialog" aria-modal="true">
            <div @click.outside="open = false" x-init="$watch('open', v => v && $nextTick(() => $el.querySelector('button[type=submit]')?.focus()))" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 text-start shadow-xl dark:bg-slate-900">
                <h2 class="text-lg font-semibold">{{ $title ?? __('Are you sure?') }}</h2>
                @if ($message)<p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $message }}</p>@endif
                <form method="POST" action="{{ $action }}" class="mt-5 space-y-4">
                    @csrf
                    @if (strtoupper($method) !== 'POST') @method($method) @endif
                    @foreach ($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                    {{ $slot }}
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn btn-secondary" @click="open = false">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn {{ $variant === 'danger' ? 'btn-danger' : 'btn-primary' }}">{{ __('Confirm') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
