<x-layouts.auth title="Create an account" lead="Student accounts are reviewed by a System Administrator before the first sign-in." :wide="true">
    <x-slot:heading>Create your <em>account.</em></x-slot:heading>

    <form method="POST" action="{{ route('register.store') }}" class="auth-form grid gap-5" x-data="authForm" @submit="submit($event)">
        @csrf

        @error('form')
            <p class="auth-alert flex items-start gap-[0.7rem] py-3.5 px-4 rounded-[0.875rem] text-[0.9375rem] leading-[1.45] bg-[rgb(240_154_134_/_0.1)] text-(--coral-text)" id="form-error" role="alert"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>
        @enderror

        <fieldset class="auth-fieldset grid gap-[1.1rem] min-w-0 m-0 p-0">
            <legend class="auth-legend mb-[0.85rem] p-0 text-[1.375rem] font-medium tracking-[-0.01em] leading-[1.2] font-[family-name:var(--font-display)]">About you</legend>

            <x-auth.field name="full_name" label="Full name" autocomplete="name" maxlength="150" required data-required-message="Enter your full name." />

            <div class="auth-row grid gap-[1.1rem] min-[36rem]:grid-cols-2">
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

        <fieldset class="auth-fieldset grid gap-[1.1rem] min-w-0 m-0 p-0">
            <legend class="auth-legend mb-[0.85rem] p-0 text-[1.375rem] font-medium tracking-[-0.01em] leading-[1.2] font-[family-name:var(--font-display)]">Your studies</legend>

            <div class="auth-row grid gap-[1.1rem] min-[36rem]:grid-cols-2">
                <x-auth.field name="academic_program" label="Academic programme" :optional="true" maxlength="100" />
                <x-auth.field name="study_level" label="Study level" :optional="true" maxlength="30" placeholder="For example, Year 2" />
            </div>
        </fieldset>

        <fieldset class="auth-fieldset grid gap-[1.1rem] min-w-0 m-0 p-0">
            <legend class="auth-legend mb-[0.85rem] p-0 text-[1.375rem] font-medium tracking-[-0.01em] leading-[1.2] font-[family-name:var(--font-display)]">Password</legend>

            <div class="auth-row grid gap-[1.1rem] min-[36rem]:grid-cols-2">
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

        <button type="submit" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline" :disabled="submitting" :aria-busy="submitting.toString()">
            <span class="auth-spinner w-[1.1rem] h-[1.1rem] rounded-[99px]" x-show="submitting" x-cloak aria-hidden="true"></span>
            <span x-text="submitting ? 'Creating account…' : 'Create account'">Create account</span>
        </button>
    </form>

    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}" class="auth-link text-(--text) font-semibold">Sign in</a></p>
</x-layouts.auth>
