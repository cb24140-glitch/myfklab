<x-layouts.auth title="Access denied" lead="Your account doesn't have access to this page. If you think it should, contact a System Administrator." :centered="true">
    <x-slot:heading>No access to <em>this page.</em></x-slot:heading>

    <div class="auth-actions flex flex-wrap gap-3 mt-8">
        @auth
            <a href="{{ route('home') }}" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline">Go to your dashboard</a>
        @else
            <a href="{{ route('login') }}" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline">Sign in</a>
        @endauth
    </div>
</x-layouts.auth>
