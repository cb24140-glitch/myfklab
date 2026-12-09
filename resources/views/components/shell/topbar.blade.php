@props(['title' => null, 'breadcrumbs' => []])

<header class="shell-topbar">
    {{-- Desktop: collapse or expand the rail --}}
    <button
        type="button"
        class="icon-btn topbar-toggle"
        aria-controls="shell-rail"
        aria-expanded="true"
        aria-label="Collapse sidebar"
        :aria-expanded="(!collapsed).toString()"
        :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        @click="toggleRail()"
    >
        <x-ui.icon name="panel-close" class="when-rail-expanded" />
        <x-ui.icon name="panel-open" class="when-rail-collapsed" />
    </button>

    {{-- Tablet: open the navigation drawer --}}
    <button type="button" class="icon-btn topbar-menu" aria-label="Open navigation" aria-haspopup="dialog" aria-controls="shell-drawer" @click="openDrawer()">
        <x-ui.icon name="menu" />
    </button>

    {{-- Phone: brand mark and the current page --}}
    <x-shell.mark class="topbar-mark" :size="28" />
    @if ($title)
        <span class="topbar-title">{{ $title }}</span>
    @endif

    @if ($breadcrumbs)
        <nav class="crumbs" aria-label="Breadcrumb">
            <ol>
                @foreach ($breadcrumbs as $crumb)
                    <li>
                        @unless ($loop->first)
                            <x-ui.icon name="chevron-right" :size="14" class="text-ink-disabled" />
                        @endunless
                        @if ($loop->last || empty($crumb['url']))
                            <span @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
                        @else
                            <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif

    <div class="topbar-actions">
        {{-- The page's primary action, shown here once its header scrolls out of view (tablet and desktop). --}}
        <div class="topbar-page-actions">@stack('bar-actions')</div>
        {{ $slot }}
    </div>
</header>
