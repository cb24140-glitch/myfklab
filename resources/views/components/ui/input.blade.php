@props(['name', 'id' => null, 'type' => 'text', 'icon' => null, 'invalid' => false, 'describedBy' => null])

@php
    $id ??= $name;
    // An invalid field names its error (rendered by x-ui.field as "{id}-error") unless told otherwise.
    $describedBy ??= $invalid ? $id.'-error' : null;
@endphp

@if ($icon)
    <div class="input-with-icon">
        <x-ui.icon :name="$icon" :size="16" />
@endif
<input
    type="{{ $type }}"
    name="{{ $name }}"
    id="{{ $id }}"
    @if ($invalid) aria-invalid="true" @endif
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->class('input') }}
>
@if ($icon)
    </div>
@endif
