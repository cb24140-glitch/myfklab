<x-layouts.auth title="Sign in" lead="Your lab workspace for access, equipment, and reservations." :centered="true">
    <x-slot:heading>Sign in to <em>MyFKLab.</em></x-slot:heading>

    <form method="POST" action="{{ route('login.attempt') }}" class="auth-form grid gap-5" x-data="authForm" @submit="submit($event)">
        @csrf

        @error('form')
            <p class="auth-alert flex items-start gap-[0.7rem] py-3.5 px-4 rounded-[0.875rem] text-[0.9375rem] leading-[1.45] bg-[rgb(240_154_134_/_0.1)] text-(--coral-text)" id="form-error" role="alert"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>
        @enderror

        <x-auth.field
            name="identifier"
            label="University ID or email"
            placeholder="Enter your University ID or email"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            maxlength="150"
            required
            data-required-message="Enter your University ID or email."
            :invalid="$errors->has('form')"
            :describedby="$errors->has('form') ? 'form-error' : null"
        />

        <x-auth.password
            name="password"
            label="Password"
            placeholder="Enter your password"
            autocomplete="current-password"
            maxlength="255"
            required
            data-required-message="Enter your password."
            :invalid="$errors->has('form')"
        />

        <button type="submit" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline" :disabled="submitting" :aria-busy="submitting.toString()">
            <span class="auth-spinner w-[1.1rem] h-[1.1rem] rounded-[99px]" x-show="submitting" x-cloak aria-hidden="true"></span>
            <span x-text="submitting ? 'Signing in…' : 'Sign in'">Sign in</span>
            <x-ui.icon name="arrow-right" x-show="!submitting" />
        </button>
    </form>

    <p class="auth-switch">New here? <a href="{{ route('register') }}" class="auth-link text-(--text) font-semibold">Create a student account</a></p>
</x-layouts.auth>
