@props([
    'title' => null,
    'nav' => [],
    'current' => null,
    'user' => [],
    'breadcrumbs' => [],
    'signOut' => null,
    'homeUrl' => '#',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-rail="expanded">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#f6f4ef">
    <link rel="preload" href="/fonts/geist.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/newsreader.woff2" as="font" type="font/woff2" crossorigin>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · MyFKLab' : 'MyFKLab' }}</title>

    {{-- Before first paint: restore the theme and rail state, and decide whether the page entrance runs. --}}
    <script>
        (function () {
            var root = document.documentElement;
            try {
                if (window.localStorage.getItem('myfklab:rail') === 'true') root.dataset.rail = 'collapsed';
                if (window.localStorage.getItem('myfklab:theme') === 'dark') {
                    root.dataset.theme = 'dark';
                    document.querySelector('meta[name="theme-color"]').setAttribute('content', '#0b1621');
                }
            } catch (error) {}
            var entry = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
            var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!reduced && !(entry && entry.type === 'back_forward')) root.setAttribute('data-enter-pending', '');
            window.addEventListener('pagereveal', function (event) {
                if (event.viewTransition) root.removeAttribute('data-enter-pending');
            });
        })();
    </script>

    {{-- Declared inline so the next page opts in to view transitions, and a dark page paints dark, before any stylesheet arrives. --}}
    <style>
        :root[data-theme='dark'] { color-scheme: dark; background-color: #0b1621; }
        @view-transition { navigation: auto; }
        @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }
        @media print { :root[data-theme='dark'] { color-scheme: light; background-color: #fff; } }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="shell">
    <a href="#main" class="skip-link">Skip to content</a>
    <x-ui.toasts />

    <div class="shell">
        <div id="shell-rail" class="shell-rail">
            <x-shell.sidebar :nav="$nav" :current="$current" :user="$user" :sign-out="$signOut" :home-url="$homeUrl" context="rail" />
        </div>

        <div class="shell-column">
            <x-shell.topbar :title="$title" :breadcrumbs="$breadcrumbs">{{ $actions ?? '' }}</x-shell.topbar>

            <main id="main" class="shell-main" tabindex="-1">
                <div class="shell-content">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <x-shell.bottom-nav :nav="$nav" :current="$current" :user="$user" :sign-out="$signOut" />

    {{-- Tablet navigation drawer --}}
    <dialog id="shell-drawer" class="overlay" x-ref="drawer" aria-label="Navigation" @cancel.prevent="closeDrawer()">
        <div class="overlay-scrim" data-overlay-scrim @click="closeDrawer()"></div>
        <div class="drawer-panel" data-overlay-panel>
            <x-ui.icon-button icon="x" label="Close navigation" class="drawer-close" x-on:click="closeDrawer()" />
            <x-shell.sidebar :nav="$nav" :current="$current" :user="$user" :sign-out="$signOut" :home-url="$homeUrl" context="drawer" />
        </div>
    </dialog>
</body>
</html>
