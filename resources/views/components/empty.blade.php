@props(['icon' => 'info', 'message'])
<div class="flex flex-col items-center justify-center gap-3 py-12 text-center text-slate-500 dark:text-slate-400">
    <x-icon :name="$icon" class="size-10 text-slate-300 dark:text-slate-600" />
    <p class="text-sm">{{ $message }}</p>
    {{ $slot }}
</div>
