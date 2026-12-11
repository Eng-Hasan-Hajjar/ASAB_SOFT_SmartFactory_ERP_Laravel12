@props(['name', 'label', 'checked' => false, 'value' => '1'])
<label {{ $attributes->merge(['class' => 'flex items-center gap-2 text-sm']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" class="size-4 rounded border-slate-300 dark:border-slate-600" @checked(old($name, $checked))>
    {{ $label }}
</label>
