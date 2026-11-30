@props([
    'id' => null,
    'name',
    'type' => 'text',
    'disabled' => false,
    'label' => false,
    'required' => false,
])

@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
    $iconClass = isset($icon) ? "pl-8" : "pl-2";

    $baseClass = "relative overflow-hidden rounded shadow-sm transition-colors duration-300 border text-xs py-1.5 text-slate-700";
    if ($hasError && !$disabled) {
        $styleClass = "pr-8 text-red-500 border-red-500 has-[:focus]:border-red-500";
    } else {
        $styleClass = "bg-white pr-2 border-slate-300 has-[:focus]:border-blue-500 has-[:disabled]:text-slate-200 has-[:disabled]:border-slate-200 has-[:disabled]:bg-slate-100 has-[:disabled]:cursor-not-allowed";
    }

    $finalClass = implode(" ", [$baseClass, $styleClass, $iconClass]);
@endphp

<div class="w-full space-y-1 group" >
    @if ($label)
        <label for="{{ $id }}" class="inline-flex flex-row items-center gap-1 text-xs font-semibold text-slate-600">
            {{ $label }}
            @if ($required)
                <span class="text-xs text-red-500">*</span>
            @endif
        </label>
    @endif

    <div class="{{ $finalClass }}">
        @if (isset($icon))
            <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none {{ $disabled ? 'text-slate-500' : 'text-slate-400' }}" >
                {{ $icon }}
            </div>
        @endif

        @if ($type === 'textarea')
            <textarea 
                id="{{ $id }}"
                name="{{ $name }}"
                @disabled($disabled)
                {{ $attributes->merge(['class' => 'bg-transparent disabled:cursor-not-allowed w-full border-none focus:outline-none focus:ring-0 p-0']) }}
            ></textarea>
        @else
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="{{ $type }}"
                @disabled($disabled)
                {{ $attributes->merge(['class' => 'bg-transparent disabled:text-slate-300 disabled:cursor-not-allowed w-full border-none focus:outline-none focus:ring-0 p-0']) }}
            />
        @endif

        @if ($hasError && !$disabled)
            <div class="absolute inset-y-0 right-0 pr-3 flex items-center space-x-2 pointer-events-none" >
                <x-icon name="info" class="size-4 text-red-500" />
            </div>
        @endif
    </div>

    @if (!$disabled)
        @error($name)
            <p class="text-sm text-red-500">
                {{ $message }}
            </p>
        @enderror
    @endif
</div>