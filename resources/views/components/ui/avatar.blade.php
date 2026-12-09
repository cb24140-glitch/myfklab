@props([
    // A User, or a query row with user_id, full_name, profile_image and (optionally) deleted_at.
    'user' => null,
    // xs 24px (inline with text) · sm 32px (topbar, list rows) · lg 40px (account panel, identity cards) · xl 56px (person pages)
    'size' => 'sm',
    // Accessible name. Leave empty when the person's name is already written next to the avatar.
    'label' => null,
    'loading' => 'lazy',
])

@php
    $name = trim((string) ($user->full_name ?? ''));
    $initials = collect(preg_split('/\s+/', $name))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
    $src = \App\Services\Module1\ProfilePhotos::url($user);
    $pixels = ['xs' => 24, 'sm' => 32, 'lg' => 40, 'xl' => 56][$size] ?? 32;
@endphp

{{-- Initials sit under the photo, so they show while it loads and if it is missing or fails. --}}
<span
    {{ $attributes->class(['avatar', 'avatar-'.$size => $size !== 'sm', 'avatar-has-photo' => $src]) }}
    @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
>
    <span class="avatar-initials">{{ $initials ?: '?' }}</span>
    @if ($src)
        <img src="{{ $src }}" alt="" width="{{ $pixels }}" height="{{ $pixels }}" class="avatar-img" loading="{{ $loading }}" decoding="async" data-avatar-img>
    @endif
</span>
