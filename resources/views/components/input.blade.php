@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'bag' => 'default'])
@php $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name)); $err = $errors->getBag($bag)->first($name); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="form-label">{{ $label }}</label>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if($type !== 'password') value="{{ old($name, $value) }}" @endif
           {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-input'.($err ? ' border-rose-500 focus:border-rose-500 focus:ring-rose-500/30' : '')]) }}
           @if($err) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if ($hint && ! $err)<p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>@endif
    @if ($err)<p id="{{ $id }}-error" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $err }}</p>@endif
</div>
