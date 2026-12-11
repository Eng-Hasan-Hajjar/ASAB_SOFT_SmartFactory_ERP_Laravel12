{{-- Toast notification for flash messages (auto-dismiss, screen-reader announced). --}}
@if (session('status'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition role="status" aria-live="polite"
         class="fixed end-4 bottom-4 z-[70] flex max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-white p-4 text-sm shadow-lg dark:border-emerald-900 dark:bg-slate-900" data-test="toast">
        <x-icon name="check" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
        <div class="flex-1 text-slate-800 dark:text-slate-100">{{ session('status') }}</div>
        <button type="button" @click="show = false" aria-label="{{ __('Close') }}" class="text-slate-400"><x-icon name="x" class="size-4" /></button>
    </div>
@endif
