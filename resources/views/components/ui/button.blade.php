@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconRight' => null,
    'loading' => false,
    'disabled' => false,
    'block' => false,
])

@php
    $classes = collect([
        'btn',
        'btn-'.$variant,
        $size === 'sm' ? 'btn-sm' : null,
        $block ? 'btn-block' : null,
    ])->filter()->implode(' ');
    $iconSize = $size === 'sm' ? 16 : 18;
@endphp

@if ($href && ! $disabled)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->class($classes) }}
        @if ($disabled) disabled @endif
        @if ($loading) data-loading aria-busy="true" @endif
    >
        @if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
        @if ($loading)<x-ui.icon name="spinner" :size="16" class="btn-spinner" />@endif
    </button>
@endif
