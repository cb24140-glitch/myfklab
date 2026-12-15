@props(['nav' => [], 'current' => null, 'user' => [], 'signOut' => null, 'homeUrl' => '#', 'context' => 'rail'])

{{-- Role navigation. Rendered twice: in the desktop rail and in the tablet drawer ($context keeps ids unique). --}}
<div class="rail">
    <a href="{{ $homeUrl }}" class="rail-brand" aria-label="MyFKLab home · UMPSA">
        <x-shell.mark class="brand-mark" />
        <span class="brand-word" aria-hidden="true" translate="no">
            <span class="brand-name">MyFKLab</span>
            <span class="brand-unit">Faculty of Computing</span>
        </span>
        <img src="{{ asset('images/umpsa-logo.webp') }}" alt="" class="brand-umpsa-logo" width="28" height="41" decoding="async">
    </a>

    <nav class="rail-scroll" aria-label="Main">
        @foreach ($nav as $group)
            <div class="rail-group">
                <p class="rail-group-label" id="{{ $context }}-group-{{ $group['key'] }}">{{ $group['label'] }}</p>
                <div class="rail-list" @if ($context === 'rail') data-rail-glide @endif>
                    <ul class="grid gap-0.5" aria-labelledby="{{ $context }}-group-{{ $group['key'] }}">
                        @foreach ($group['items'] as $item)
                            <li><x-shell.nav-item :item="$item" :active="$item['key'] === $current" /></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </nav>

    @if ($user)
        <div class="rail-foot">
            <span class="avatar" role="img" aria-label="Signed in as {{ $user['name'] }}, {{ $user['role'] }}">{{ $user['initials'] }}</span>
            <div class="rail-person" aria-hidden="true">
                <span class="rail-person-name">{{ $user['name'] }}</span>
                <span class="rail-person-role">{{ $user['role'] }}</span>
            </div>
            @if (! empty($signOut['action']))
                <form method="POST" action="{{ $signOut['action'] }}">
                    @csrf
                    <x-ui.icon-button icon="log-out" :label="$signOut['label'] ?? 'Sign out'" type="submit" />
                </form>
            @elseif (! empty($signOut['href']))
                <x-ui.icon-button icon="log-out" :label="$signOut['label'] ?? 'Sign out'" :href="$signOut['href']" />
            @endif
        </div>
    @endif
</div>
