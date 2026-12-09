<x-layouts.auth title="Access denied" lead="Your account doesn't have access to this page. If you think it should, contact a System Administrator." :centered="true">
    <x-slot:heading>No access to <em>this page.</em></x-slot:heading>

    <div class="auth-actions">
        @auth
            <a href="{{ route('home') }}" class="auth-submit">Go to your dashboard</a>
        @else
            <a href="{{ route('login') }}" class="auth-submit">Sign in</a>
        @endauth
    </div>
</x-layouts.auth>
