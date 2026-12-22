@props(['size' => 32])

<img {{ $attributes }} src="{{ asset('images/umpsa-logo.webp') }}" alt="" width="{{ (int) round($size * 0.7) }}" height="{{ $size }}" decoding="async" aria-hidden="true">
