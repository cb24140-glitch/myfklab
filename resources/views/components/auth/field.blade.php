@props(['name', 'label', 'type' => 'text', 'hint' => null, 'optional' => false, 'invalid' => false, 'describedby' => null])

@php
    $id = 'field-'.$name;
    $error = $errors->first($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $id.'-error', $describedby]));
@endphp

<div class="auth-field flex flex-col gap-2.5 min-w-0">
    <label class="auth-label flex items-baseline justify-between gap-3 text-[0.9375rem] font-[550]" for="{{ $id }}">
        <span>{{ $label }}</span>
        @if ($optional)
            <span class="auth-optional text-(--faint) text-[0.8125rem] font-normal">Optional</span>
        @endif
    </label>
    <input
        {{ $attributes->merge(['class' => 'auth-input w-full h-13 rounded-[0.875rem] bg-[rgb(4_17_23_/_0.6)] text-(--text) text-[1rem]']) }}
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name) }}"
        aria-describedby="{{ $describedBy }}"
        @if ($error || $invalid) aria-invalid="true" @endif
    >
    @if ($hint)
        <p class="auth-hint text-(--soft) text-[0.8125rem] leading-[1.45]" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    <p class="auth-error text-(--coral-text) text-[0.875rem] leading-[1.4]" id="{{ $id }}-error" @unless ($error) hidden @endunless>{{ $error }}</p>
</div>
