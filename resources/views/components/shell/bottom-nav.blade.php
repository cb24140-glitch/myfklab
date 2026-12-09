@props(['nav' => [], 'current' => null, 'user' => [], 'signOut' => null])

@php
    // Up to four workspace destinations in the bar; everything else (and the account) lives under More.
    $groups = collect($nav);
    $workspace = $groups->firstWhere('key', 'workspace')['items'] ?? [];
    $primary = array_slice($workspace, 0, 4);
    $overflow = array_slice($workspace, 4);
    $others = $groups->reject(fn ($group) => $group['key'] === 'workspace')->values();
    $moreKeys = collect($overflow)->pluck('key')
        ->merge($others->flatMap(fn ($group) => collect($group['items'])->pluck('key')));
    $moreActive = $moreKeys->contains($current);
    $hasMore = $overflow || $others->isNotEmpty() || $user;
@endphp

@if (count($primary) > 1 || $hasMore)

<nav class="shell-bottombar" aria-label="Main">
    @foreach ($primary as $item)
        @php $active = $item['key'] === $current; @endphp
        <a href="{{ $item['url'] }}" class="bar-item" @if ($active) aria-current="page" @endif>
            <span class="bar-icon">
                @if ($active)<span class="bar-pill" aria-hidden="true"></span>@endif
                <x-ui.icon :name="$item['icon']" :size="20" />
            </span>
            <span class="bar-label">{{ $item['short'] ?? $item['label'] }}</span>
        </a>
    @endforeach

    @if ($hasMore)
    <button type="button" class="bar-item" aria-haspopup="dialog" aria-controls="shell-sheet" @if ($moreActive) data-active @endif @click="openSheet()">
        <span class="bar-icon">
            @if ($moreActive)<span class="bar-pill" aria-hidden="true"></span>@endif
            <x-ui.icon name="more" :size="20" />
        </span>
        <span class="bar-label">More</span>
    </button>
    @endif
</nav>

@if ($hasMore)
<dialog id="shell-sheet" class="overlay" x-ref="sheet" aria-labelledby="shell-sheet-title" @cancel.prevent="closeSheet()">
    <div class="overlay-scrim" data-overlay-scrim @click="closeSheet()"></div>
    <div class="sheet-panel" data-overlay-panel>
        <div class="sheet-handle" aria-hidden="true"></div>
        <div class="sheet-head">
            <h2 id="shell-sheet-title" class="sheet-title">More</h2>
            <x-ui.icon-button icon="x" label="Close" x-on:click="closeSheet()" />
        </div>

        @if ($overflow)
            <div class="sheet-section">
                <ul>
                    @foreach ($overflow as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="sheet-link" @if ($item['key'] === $current) aria-current="page" @endif>
                                <x-ui.icon :name="$item['icon']" :size="20" />{{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @foreach ($others as $group)
            <div class="sheet-section">
                <p class="sheet-section-label" id="sheet-group-{{ $group['key'] }}">{{ $group['label'] }}</p>
                <ul aria-labelledby="sheet-group-{{ $group['key'] }}">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="sheet-link" @if ($item['key'] === $current) aria-current="page" @endif>
                                <x-ui.icon :name="$item['icon']" :size="20" />{{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @if ($user)
            <div class="sheet-section">
                <div class="sheet-person">
                    <span class="avatar" aria-hidden="true">{{ $user['initials'] }}</span>
                    <div class="grid leading-tight">
                        <span class="text-sm font-medium">{{ $user['name'] }}</span>
                        <span class="text-xs text-ink-faint">{{ $user['role'] }}</span>
                    </div>
                </div>
                @if (! empty($signOut['action']))
                    <form method="POST" action="{{ $signOut['action'] }}">
                        @csrf
                        <button type="submit" class="sheet-link"><x-ui.icon name="log-out" :size="20" />{{ $signOut['label'] ?? 'Sign out' }}</button>
                    </form>
                @elseif (! empty($signOut['href']))
                    <a href="{{ $signOut['href'] }}" class="sheet-link"><x-ui.icon name="log-out" :size="20" />{{ $signOut['label'] ?? 'Sign out' }}</a>
                @endif
            </div>
        @endif
    </div>
</dialog>
@endif
@endif
