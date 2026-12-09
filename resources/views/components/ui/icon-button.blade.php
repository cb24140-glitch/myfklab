@props(['icon', 'label', 'href' => null, 'size' => 18, 'type' => 'button'])

{{-- Icon-only control. The label is required and becomes the accessible name. --}}
@if ($href)
    <a href="{{ $href }}" aria-label="{{ $label }}" {{ $attributes->class('icon-btn') }}>
        <x-ui.icon :name="$icon" :size="$size" />
    </a>
@else
    <button type="{{ $type }}" aria-label="{{ $label }}" {{ $attributes->class('icon-btn') }}>
        <x-ui.icon :name="$icon" :size="$size" />
    </button>
@endif
