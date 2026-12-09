@props(['name', 'label', 'hint' => null, 'invalid' => false, 'describedby' => null])

@php
    $id = 'field-'.$name;
    $error = $errors->first($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $id.'-error', $describedby]));
@endphp

{{-- The field returns to type="password" on submit so password managers recognise it. --}}
<div class="auth-field flex flex-col gap-2.5 min-w-0" x-data="{ visible: false, capsLock: false }" x-on:auth-submitting.window="visible = false">
    <label class="auth-label flex items-baseline justify-between gap-3 text-[0.9375rem] font-[550]" for="{{ $id }}">{{ $label }}</label>
    <div class="auth-password relative">
        <input
            {{ $attributes->merge(['class' => 'auth-input w-full h-13 rounded-[0.875rem] bg-[rgb(4_17_23_/_0.6)] text-(--text) text-[1rem]']) }}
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
        <button type="button" class="auth-reveal absolute top-1.5 right-1.5 grid place-items-center w-10 h-10 rounded-[0.625rem] text-(--faint)" aria-label="Show password" aria-controls="{{ $id }}" :aria-pressed="visible.toString()" @click="visible = !visible" x-cloak>
            <x-ui.icon name="eye" size="20" x-show="!visible" />
            <x-ui.icon name="eye-off" size="20" x-show="visible" x-cloak />
        </button>
    </div>
    <p class="auth-caps -mt-2.5" role="status"><span x-show="capsLock" x-cloak><x-ui.icon name="info" size="15" />Caps Lock is on</span></p>
    @if ($hint)
        <p class="auth-hint text-(--soft) text-[0.8125rem] leading-[1.45]" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    <p class="auth-error text-(--coral-text) text-[0.875rem] leading-[1.4]" id="{{ $id }}-error" @unless ($error) hidden @endunless>{{ $error }}</p>
</div>
