@props(['user', 'profileUrl' => null])

<div class="menu" x-data="menu">
    <button
        type="button"
        class="account-trigger"
        x-ref="trigger"
        aria-controls="account-panel"
        aria-expanded="false"
        :aria-expanded="open.toString()"
        @click="toggle()"
    >
        <x-ui.avatar :user="$user" loading="eager" />
        <span class="account-trigger-name">{{ $user->full_name }}</span>
        <span class="sr-only">Account menu for {{ $user->full_name }}</span>
        <x-ui.icon name="chevron-down" :size="16" class="account-trigger-chevron" />
    </button>

    <div id="account-panel" class="menu-panel" x-show="open" x-cloak x-transition.origin.top.right.duration.150ms>
        <div class="menu-person">
            <x-ui.avatar :user="$user" size="lg" loading="eager" />
            <div class="grid min-w-0 gap-0.5">
                <span class="truncate text-sm font-medium">{{ $user->full_name }}</span>
                <span class="truncate text-xs text-ink-faint">{{ $user->role }}</span>
            </div>
        </div>

        <dl class="menu-facts">
            <div><dt>University ID</dt><dd><x-ui.asset-tag>{{ $user->university_id }}</x-ui.asset-tag></dd></div>
            <div><dt>Email</dt><dd class="truncate">{{ $user->email }}</dd></div>
        </dl>

        <div class="menu-section">
            <button type="button" class="menu-item" role="switch" aria-checked="false" x-data="themeToggle" :aria-checked="dark.toString()" @click="toggle()">
                <span class="menu-item-icon"><x-ui.icon name="moon" :size="16" /></span>
                <span class="flex-1 text-sm">Dark theme</span>
                <span class="menu-switch" aria-hidden="true"></span>
            </button>
            @if ($profileUrl)
                <a href="{{ $profileUrl }}" class="menu-item"><span class="menu-item-icon"><x-ui.icon name="user" :size="16" /></span><span class="text-sm">My profile</span></a>
            @endif
            <form method="POST" action="{{ route('logout') }}" data-no-guard>
                @csrf
                <button type="submit" class="menu-item"><span class="menu-item-icon"><x-ui.icon name="log-out" :size="16" /></span><span class="text-sm">Sign out</span></button>
            </form>
        </div>
    </div>
</div>
