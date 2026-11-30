@props([
    'id' => null,
    'name',
    'label' => false,
    'required' => false,
    'options' => [],
    'selected' => null,
    'placeholder' => ''
])

@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);

    $baseClass = "w-full rounded shadow-sm transition-colors duration-300 border text-xs py-2.5 text-slate-700";
    if ($hasError) {
        $styleClass = "pr-8 text-red-500 border-red-500 focus:border-red-500";
    } else {
        $styleClass = "text-slate-600 bg-white pr-2 border-slate-300 focus:border-blue-500 disabled:text-slate-400 disabled:border-slate-200 disabled:bg-slate-100 disabled:cursor-not-allowed";
    }

    $finalClass = collect([
        $baseClass, $styleClass
    ])->filter()->implode(' ');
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

    <select {{ $attributes->merge(['class' => $finalClass]) }}>
        <option value="" {{ is_null($selected) ? 'selected' : '' }} >{{ $placeholder }}</option>
        @foreach ($options as $option)
            <option value="{{ $option['value'] }}"
                {{ $selected == $option['value'] ? 'selected' : '' }}
                {{ $option['disabled'] ? 'disabled' : '' }}
            >
                {{ $option['label'] }}
            </option>
        @endforeach
    </select>

    @error($name)
        <p class="text-sm text-red-500">
            {{ $message }}
        </p>
    @enderror
</div>