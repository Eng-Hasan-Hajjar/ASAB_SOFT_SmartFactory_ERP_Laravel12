@foreach (['role', 'general'] as $key)
    @if ($errors->has($key))
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200">
            <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
            <div>{{ $errors->first($key) }}</div>
        </div>
    @endif
@endforeach
