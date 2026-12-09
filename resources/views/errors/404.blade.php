<x-layouts.auth title="Page not found" lead="The link may be out of date, or the page may have moved." :centered="true">
    <x-slot:heading>Page <em>not found.</em></x-slot:heading>

    <div class="auth-actions">
        @auth
            <a href="{{ route('home') }}" class="auth-submit">Go to your dashboard</a>
        @else
            <a href="{{ route('landing') }}" class="auth-submit">Go to the home page</a>
        @endauth
    </div>
</x-layouts.auth>
