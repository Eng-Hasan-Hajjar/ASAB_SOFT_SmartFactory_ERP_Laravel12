@props(['items', 'uploadAction' => null, 'title' => null])
{{-- Private attachments: links point to the authorizing download controller only. --}}
<section class="card">
    <div class="flex items-center justify-between border-b border-slate-200 p-4 dark:border-slate-800">
        <h2 class="font-semibold">{{ $title ?? __('Attachments') }}</h2>
        <span class="flex items-center gap-1 text-xs text-slate-500"><x-icon name="lock" class="size-3" /> {{ __('Private storage') }}</span>
    </div>
    <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
        @forelse ($items as $file)
            <li class="flex items-center justify-between gap-3 p-4" data-test="attachment">
                <div class="min-w-0">
                    <a href="{{ route('tenant.attachments.download', ['attachment' => $file]) }}" class="block truncate font-medium text-brand-700 hover:underline dark:text-brand-400" dir="auto">{{ $file->original_name }}</a>
                    <div class="text-xs text-slate-500">{{ $file->humanSize() }} · {{ $file->uploader?->name }} · {{ $file->created_at->format('Y-m-d') }} @if($file->category) · {{ __('attachment_category.'.$file->category) }} @endif</div>
                </div>
                @can('delete', $file)
                    <x-confirm :action="route('tenant.attachments.destroy', ['attachment' => $file])" method="DELETE" :label="__('Remove')" icon="trash"
                               button-class="btn btn-ghost p-2 text-rose-600" :message="__('Remove this file from the record?')" />
                @endcan
            </li>
        @empty
            <li><x-empty icon="clipboard" :message="__('No files attached.')" /></li>
        @endforelse
    </ul>
    @if ($uploadAction)
        <form method="POST" action="{{ $uploadAction }}" enctype="multipart/form-data" class="flex flex-col gap-2 border-t border-slate-200 p-4 sm:flex-row sm:items-end dark:border-slate-800">
            @csrf
            <div class="flex-1">
                <label class="form-label" for="file-{{ $uid = uniqid() }}">{{ __('Upload file') }}</label>
                <input id="file-{{ $uid }}" type="file" name="file" required class="form-input" accept=".{{ implode(',.', config('erp.attachments.extensions')) }}">
                <p class="mt-1 text-xs text-slate-500">{{ __('Allowed: :types — max :size MB', ['types' => implode(', ', config('erp.attachments.extensions')), 'size' => config('erp.attachments.max_kb') / 1024]) }}</p>
                @error('file')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            {{ $slot }}
            <button class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('Upload') }}</button>
        </form>
    @endif
</section>
