@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
])

@php
    $baseclass = 'inline-flex items-center justify-center font-medium text-center focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400';

    $sizeclass = [
        'md' => 'px-4 py-2.5 text-sm rounded-md',
        'sm' => 'px-3 py-2 text-xs rounded',
        'lg' => 'px-5 py-3 text-base rounded-lg'
    ][$size];

    $variantclass = [
        'primary' => 'text-white bg-blue-500 hover:bg-blue-600 focus:ring-blue-300',
        'success' => 'text-white bg-emerald-500 hover:bg-emerald-600 focus:ring-emerald-300',
        'danger' => 'text-white bg-red-500 hover:bg-red-600 focus:ring-red-300',
    ][$variant];

    $finalclass = implode(' ', [$baseclass, $sizeclass, $variantclass]);
@endphp

<button
    @disabled($disabled)
    {{ $attributes->merge(['class' => $finalclass]) }}
>
    {{ $slot }}
</button>