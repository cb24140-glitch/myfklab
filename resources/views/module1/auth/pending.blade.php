@php($account = session('pendingAccount'))

<x-layouts.auth
    title="Awaiting approval"
    lead="Your registration has been submitted successfully. Your account is waiting for administrator approval."
    :centered="true"
    :wide="true"
>
    <x-slot:before>
        <div class="auth-status">
            <span class="auth-status-icon"><x-ui.icon name="hourglass" size="18" /></span>
            <p class="auth-status-label"><span class="sr-only">Account status: </span>Pending approval</p>
        </div>
    </x-slot:before>

    <x-slot:heading>Your account is <em>awaiting approval.</em></x-slot:heading>

    <ol class="auth-steps" aria-label="Account progress">
        <li class="auth-step" data-state="done">
            <span class="auth-step-node"><x-ui.icon name="check" size="14" /></span>
            <span class="auth-step-label">Registration submitted<span class="sr-only">, completed</span></span>
        </li>
        <li class="auth-step" data-state="current" aria-current="step">
            <span class="auth-step-node"></span>
            <span class="auth-step-label">Awaiting approval<span class="sr-only">, current step</span></span>
        </li>
        <li class="auth-step" data-state="upcoming">
            <span class="auth-step-node"></span>
            <span class="auth-step-label">Access to MyFKLab<span class="sr-only">, not yet available</span></span>
        </li>
    </ol>

    @if ($account)
        <dl class="auth-details" aria-label="Your account">
            <div><dt>Full name</dt><dd>{{ $account['full_name'] }}</dd></div>
            <div><dt>University ID</dt><dd class="auth-code" translate="no">{{ $account['university_id'] }}</dd></div>
            <div><dt>Email</dt><dd translate="no">{{ $account['email'] }}</dd></div>
            <div><dt>Status</dt><dd><span class="auth-badge">Pending</span></dd></div>
        </dl>
    @endif

    <a href="{{ route('login') }}" class="auth-submit auth-quiet auth-back">Back to sign in</a>

    <x-slot:footer>
        Faculty of Computing ·
        <span class="auth-foot-long">Universiti Malaysia Pahang Al-Sultan Abdullah</span><abbr class="auth-foot-short" title="Universiti Malaysia Pahang Al-Sultan Abdullah">UMPSA</abbr>
    </x-slot:footer>
</x-layouts.auth>
