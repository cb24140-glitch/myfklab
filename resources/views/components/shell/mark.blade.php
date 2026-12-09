@props(['size' => 32])

{{-- MyFKLab mark (from the approved desktop concept). Colours come from --mark-* in shell.css. --}}
<svg {{ $attributes }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <rect x="0.75" y="0.75" width="30.5" height="30.5" rx="8.5" fill="var(--mark-bg)" stroke="var(--mark-line)" stroke-width="1.5" />
    <path d="M9.5 21.5v-11l6.5 6.5 6.5-6.5v11" fill="none" stroke="var(--mark-ink)" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" />
</svg>
