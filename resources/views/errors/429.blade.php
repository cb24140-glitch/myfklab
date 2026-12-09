<x-layouts.auth title="Too many requests" lead="Too many attempts came from this connection. Wait a minute, then try again." :centered="true">
    <x-slot:heading>Please wait <em>a moment.</em></x-slot:heading>

    <div class="auth-actions">
        <a href="{{ route('landing') }}" class="auth-submit auth-quiet">Go to the home page</a>
    </div>
</x-layouts.auth>
