@props(['name', 'label', 'options' => [], 'value' => null])

{{--
    Single-choice control built on native radios (arrow keys work without script).
    $options: [value => label] or [value => ['label' => ..., 'count' => ...]].
--}}
<fieldset {{ $attributes->class('segmented') }} data-segmented>
    <legend class="sr-only">{{ $label }}</legend>
    <span class="segmented-thumb" aria-hidden="true"></span>
    @foreach ($options as $optionValue => $option)
        @php
            $text = is_array($option) ? $option['label'] : $option;
            $count = is_array($option) ? ($option['count'] ?? null) : null;
        @endphp
        <label class="segmented-option">
            <input type="radio" name="{{ $name }}" value="{{ $optionValue }}" @checked((string) $value === (string) $optionValue)>
            <span>{{ $text }}</span>
            @if (! is_null($count))<span class="segmented-count">{{ $count }}</span>@endif
        </label>
    @endforeach
</fieldset>
