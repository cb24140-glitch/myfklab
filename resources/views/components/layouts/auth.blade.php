@props(['title', 'lead' => null, 'wide' => false, 'centered' => false])

<x-layouts.public :title="$title" class="auth">
    <a class="auth-skip" href="#auth-main">Skip to main content</a>
    <x-ui.toasts />

    @if ($centered)
        <div class="auth-solo">
            <header class="auth-solo-bar">
                <x-auth.brand />
            </header>

            <main id="auth-main" class="auth-solo-main" tabindex="-1">
                <div @class(['auth-solo-body', 'auth-solo-body-wide' => $wide])>
                    {{ $before ?? '' }}
                    <h1 class="auth-title">{{ $heading }}</h1>
                    @if ($lead)
                        <p class="auth-lead">{{ $lead }}</p>
                    @endif
                    {{ $slot }}
                </div>
            </main>

            @isset($footer)
                <footer class="auth-solo-foot">{{ $footer }}</footer>
            @endisset
        </div>
    @else
        <div class="auth-shell">
            <header class="auth-panel">
                <x-auth.brand />

                <div class="auth-intro" data-auth-intro>
                    <h1 class="auth-title">{{ $heading }}</h1>
                    @if ($lead)
                        <p class="auth-lead">{{ $lead }}</p>
                    @endif
                </div>

                <x-auth.plan />

                <p class="auth-unit">Faculty of Computing · Universiti Malaysia Pahang Al-Sultan Abdullah</p>
            </header>

            <main id="auth-main" class="auth-main" tabindex="-1">
                <div @class(['auth-content', 'auth-content-wide' => $wide])>
                    {{ $slot }}
                </div>
                <p class="auth-foot">Faculty of Computing · UMPSA</p>
            </main>
        </div>
    @endif
</x-layouts.public>
