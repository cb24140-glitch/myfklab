<x-layouts.auth title="Sign in" lead="Your lab workspace for access, equipment, and reservations." :centered="true">
    <x-slot:heading>Sign in to <em>MyFKLab.</em></x-slot:heading>

    <form method="POST" action="{{ route('login.attempt') }}" class="auth-form" x-data="authForm" @submit="submit($event)">
        @csrf

        @error('form')
            <p class="auth-alert" id="form-error" role="alert"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>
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

        <button type="submit" class="auth-submit" :disabled="submitting" :aria-busy="submitting.toString()">
            <span class="auth-spinner" x-show="submitting" x-cloak aria-hidden="true"></span>
            <span x-text="submitting ? 'Signing in…' : 'Sign in'">Sign in</span>
            <x-ui.icon name="arrow-right" x-show="!submitting" />
        </button>
    </form>

    <p class="auth-switch">New here? <a href="{{ route('register') }}" class="auth-link">Create a student account</a></p>
</x-layouts.auth>
