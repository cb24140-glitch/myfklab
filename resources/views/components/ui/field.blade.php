@props(['label', 'for', 'hint' => null, 'error' => null, 'optional' => false])

<div {{ $attributes->class('field') }}>
    <label for="{{ $for }}" class="field-label">
        {{ $label }}
        @if ($optional)<span class="field-optional">(optional)</span>@endif
    </label>

    {{ $slot }}

    @if ($error)
        <p id="{{ $for }}-error" class="field-error">
            <x-ui.icon name="alert" :size="14" class="mt-px" />
            <span>{{ $error }}</span>
        </p>
    @endif
    {{-- Kept while an error shows, so a field corrected in the page can describe itself again. --}}
    @if ($hint)
        <p id="{{ $for }}-hint" class="field-hint" @if ($error) hidden @endif>{{ $hint }}</p>
    @endif
</div>
