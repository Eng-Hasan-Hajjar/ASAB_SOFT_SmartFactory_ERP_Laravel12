@props(['name', 'label' => null, 'value' => null, 'rows' => 4, 'hint' => null])
@php $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name)); $err = $errors->first($name); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="form-label">{{ $label }}</label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-input']) }} @if($err) aria-invalid="true" @endif>{{ old($name, $value) }}</textarea>
    @if ($hint && ! $err)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @if ($err)<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $err }}</p>@endif
</div>
