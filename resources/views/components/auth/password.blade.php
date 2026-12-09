@props(['name', 'label', 'hint' => null, 'invalid' => false, 'describedby' => null])

@php
    $id = 'field-'.$name;
    $error = $errors->first($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $id.'-error', $describedby]));
@endphp

{{-- The field returns to type="password" on submit so password managers recognise it. --}}
<div class="auth-field" x-data="{ visible: false, capsLock: false }" x-on:auth-submitting.window="visible = false">
    <label class="auth-label" for="{{ $id }}">{{ $label }}</label>
    <div class="auth-password">
        <input
            {{ $attributes->merge(['class' => 'auth-input']) }}
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            :type="visible ? 'text' : 'password'"
            x-on:keydown="capsLock = $event.getModifierState('CapsLock')"
            x-on:keyup="capsLock = $event.getModifierState('CapsLock')"
            x-on:blur="capsLock = false"
            aria-describedby="{{ $describedBy }}"
            @if ($error || $invalid) aria-invalid="true" @endif
        >
        <button type="button" class="auth-reveal" aria-label="Show password" aria-controls="{{ $id }}" :aria-pressed="visible.toString()" @click="visible = !visible" x-cloak>
            <x-ui.icon name="eye" size="20" x-show="!visible" />
            <x-ui.icon name="eye-off" size="20" x-show="visible" x-cloak />
        </button>
    </div>
    <p class="auth-caps" role="status"><span x-show="capsLock" x-cloak><x-ui.icon name="info" size="15" />Caps Lock is on</span></p>
    @if ($hint)
        <p class="auth-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    <p class="auth-error" id="{{ $id }}-error" @unless ($error) hidden @endunless>{{ $error }}</p>
</div>
