<x-layouts.auth title="Page not found" lead="The link may be out of date, or the page may have moved." :centered="true">
    <x-slot:heading>Page <em>not found.</em></x-slot:heading>

    <div class="auth-actions flex flex-wrap gap-3 mt-8">
        @auth
            <a href="{{ route('home') }}" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline">Go to your dashboard</a>
        @else
            <a href="{{ route('landing') }}" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline">Go to the home page</a>
        @endauth
    </div>
</x-layouts.auth>
