{{-- No account lookups here: the failure may be the database itself. --}}
<x-layouts.auth title="Something went wrong" lead="The page couldn't be loaded. Try again in a moment." :centered="true">
    <x-slot:heading>Something <em>went wrong.</em></x-slot:heading>

    <div class="auth-actions">
        <a href="{{ route('landing') }}" class="auth-submit auth-quiet">Go to the home page</a>
    </div>
</x-layouts.auth>
