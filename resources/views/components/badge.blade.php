@props(['color' => 'slate'])
@php
$map = [
    'slate' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    'green' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    'red' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
    'amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    'brand' => 'bg-brand-100 text-brand-800 dark:bg-brand-950 dark:text-brand-300',
];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium '.($map[$color] ?? $map['slate'])]) }}>{{ $slot }}</span>
