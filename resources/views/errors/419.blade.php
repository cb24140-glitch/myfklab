<x-layouts.auth title="Page expired" lead="Nothing was saved. Forms stop working after a while for your security. Go back, reload the page and try again." :centered="true">
    <x-slot:heading>This page <em>expired.</em></x-slot:heading>

    <div class="auth-actions">
        @auth
            <a href="{{ route('home') }}" class="auth-submit">Go to your dashboard</a>
        @else
            <a href="{{ route('login') }}" class="auth-submit">Sign in</a>
        @endauth
    </div>
</x-layouts.auth>
