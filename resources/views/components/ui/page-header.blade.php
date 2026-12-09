@props(['title', 'description' => null])

<header {{ $attributes->class('page-header') }} data-enter>
    <div class="min-w-0">
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)
            <p class="page-description">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="page-actions">{{ $actions }}</div>
    @endisset
</header>
