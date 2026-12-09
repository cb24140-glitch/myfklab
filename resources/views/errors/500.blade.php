{{-- No account lookups here: the failure may be the database itself. --}}
<x-layouts.auth title="Something went wrong" lead="The page couldn't be loaded. Try again in a moment." :centered="true">
    <x-slot:heading>Something <em>went wrong.</em></x-slot:heading>

    <div class="auth-actions flex flex-wrap gap-3 mt-8">
        <a href="{{ route('landing') }}" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline auth-quiet">Go to the home page</a>
    </div>
</x-layouts.auth>
