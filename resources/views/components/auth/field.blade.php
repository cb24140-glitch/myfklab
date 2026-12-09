@props(['name', 'label', 'type' => 'text', 'hint' => null, 'optional' => false, 'invalid' => false, 'describedby' => null])

@php
    $id = 'field-'.$name;
    $error = $errors->first($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $id.'-error', $describedby]));
@endphp

<div class="auth-field">
    <label class="auth-label" for="{{ $id }}">
        <span>{{ $label }}</span>
        @if ($optional)
            <span class="auth-optional">Optional</span>
        @endif
    </label>
    <input
        {{ $attributes->merge(['class' => 'auth-input']) }}
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name) }}"
        aria-describedby="{{ $describedBy }}"
        @if ($error || $invalid) aria-invalid="true" @endif
    >
    @if ($hint)
        <p class="auth-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    <p class="auth-error" id="{{ $id }}-error" @unless ($error) hidden @endunless>{{ $error }}</p>
</div>
