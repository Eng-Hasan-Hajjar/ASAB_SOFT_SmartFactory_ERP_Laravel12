<fieldset>
    <legend class="form-label">{{ __('Roles') }}</legend>
    <div class="grid gap-2 sm:grid-cols-2">
        @foreach ($roles as $role)
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 text-sm hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="mt-0.5 size-4 rounded border-slate-300" @checked(in_array($role->id, old('roles', $selected ?? [])))>
                <span><span class="font-medium">{{ $role->displayName() }}</span>@if($role->description)<span class="block text-xs text-slate-500">{{ $role->description }}</span>@endif</span>
            </label>
        @endforeach
    </div>
    @error('roles')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    @error('roles.*')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
</fieldset>
