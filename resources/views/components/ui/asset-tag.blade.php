@props(['size' => 'sm', 'label' => null])

{{-- Signature identifier: equipment codes and university IDs read like a punched asset label. --}}
<span translate="no" {{ $attributes->class(['asset-tag', 'asset-tag-lg' => $size === 'lg']) }}>@if ($label)<span class="sr-only">{{ $label }}: </span>@endif{{ $slot }}</span>
