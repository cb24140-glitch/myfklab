@props(['lines' => 3, 'label' => 'Loading…'])

{{-- Loading placeholder that keeps the layout's shape. Announced once to screen readers. --}}
<div {{ $attributes->class('grid gap-3') }} role="status" aria-live="polite">
    <span class="sr-only">{{ $label }}</span>
    @for ($i = 0; $i < $lines; $i++)
        <span class="skeleton h-4" style="width: {{ [92, 76, 58, 84, 66][$i % 5] }}%" aria-hidden="true"></span>
    @endfor
</div>
