@props(['title' => null, 'description' => null, 'flush' => false, 'headingLevel' => 2])

<section {{ $attributes->class('card') }}>
    @if ($title || isset($actions))
        <header class="card-header">
            <div class="min-w-0">
                @if ($title)
                    <h{{ $headingLevel }} class="card-title">{{ $title }}</h{{ $headingLevel }}>
                @endif
                @if ($description)
                    <p class="card-description">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $flush ? 'card-body-flush' : 'card-body' }}">
        {{ $slot }}
    </div>
</section>
