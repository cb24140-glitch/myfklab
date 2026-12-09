<x-layouts.auth title="Create an account" lead="Student accounts are reviewed by a System Administrator before the first sign-in." :wide="true">
    <x-slot:heading>Create your <em>account.</em></x-slot:heading>

    <form method="POST" action="{{ route('register.store') }}" class="auth-form" x-data="authForm" @submit="submit($event)">
        @csrf

        @error('form')
            <p class="auth-alert" id="form-error" role="alert"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>
        @enderror

        <fieldset class="auth-fieldset">
            <legend class="auth-legend">About you</legend>

            <x-auth.field name="full_name" label="Full name" autocomplete="name" maxlength="150" required data-required-message="Enter your full name." />

            <div class="auth-row">
                <x-auth.field
                    name="university_id"
                    label="University ID"
                    hint="As printed on your student card."
                    autocomplete="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    maxlength="20"
                    pattern="[A-Za-z0-9_\-]+"
                    required
                    data-required-message="Enter your University ID."
                    data-pattern-message="Use only letters, numbers, dashes and underscores."
                />
                <x-auth.field
                    name="phone_number"
                    label="Phone number"
                    type="tel"
                    :optional="true"
                    autocomplete="tel"
                    maxlength="20"
                    pattern="[0-9+\(\)\-\s]+"
                    data-pattern-message="Enter a valid phone number."
                />
            </div>

            <x-auth.field name="email" label="Email" type="email" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="150" required data-required-message="Enter your email address." />
        </fieldset>

        <fieldset class="auth-fieldset">
            <legend class="auth-legend">Your studies</legend>

            <div class="auth-row">
                <x-auth.field name="academic_program" label="Academic programme" :optional="true" maxlength="100" />
                <x-auth.field name="study_level" label="Study level" :optional="true" maxlength="30" placeholder="For example, Year 2" />
            </div>
        </fieldset>

        <fieldset class="auth-fieldset">
            <legend class="auth-legend">Password</legend>

            <div class="auth-row">
                <x-auth.password
                    name="password"
                    label="Password"
                    hint="At least 8 characters."
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="72"
                    required
                    data-required-message="Create a password."
                />
                <x-auth.password
                    name="password_confirmation"
                    label="Confirm password"
                    autocomplete="new-password"
                    maxlength="72"
                    required
                    data-required-message="Enter the password again."
                    data-matches="password"
                    data-match-message="The passwords do not match."
                />
            </div>
        </fieldset>

        <button type="submit" class="auth-submit" :disabled="submitting" :aria-busy="submitting.toString()">
            <span class="auth-spinner" x-show="submitting" x-cloak aria-hidden="true"></span>
            <span x-text="submitting ? 'Creating account…' : 'Create account'">Create account</span>
        </button>
    </form>

    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}" class="auth-link">Sign in</a></p>
</x-layouts.auth>
