@php($account = session('pendingAccount'))

<x-layouts.auth
    title="Awaiting approval"
    lead="Your registration has been submitted successfully. Your account is waiting for administrator approval."
    :centered="true"
    :wide="true"
>
    <x-slot:before>
        <div class="auth-status flex items-center gap-3 mb-6">
            <span class="auth-status-icon grid place-items-center w-10 h-10 flex-none rounded-full bg-[rgb(143_211_193_/_0.1)] text-(--mint)"><x-ui.icon name="hourglass" size="18" /></span>
            <p class="auth-status-label text-(--mint) text-[0.75rem] font-semibold tracking-[0.08em] uppercase"><span class="sr-only">Account status: </span>Pending approval</p>
        </div>
    </x-slot:before>

    <x-slot:heading>Your account is <em>awaiting approval.</em></x-slot:heading>

    <ol class="auth-steps grid grid-cols-3 gap-(--step-gap) mt-0 mb-9 mx-0 p-0 list-none max-[29.99rem]:grid-cols-[1fr] max-[29.99rem]:gap-0" aria-label="Account progress">
        <li class="auth-step relative grid justify-items-start gap-3 max-[29.99rem]:grid-cols-[var(--node)_1fr] max-[29.99rem]:items-center max-[29.99rem]:gap-x-3.5 max-[29.99rem]:pb-5" data-state="done">
            <span class="auth-step-node grid place-items-center w-(--node) h-(--node) rounded-full"><x-ui.icon name="check" size="14" /></span>
            <span class="auth-step-label text-(--soft) text-[0.9375rem] leading-[1.35]">Registration submitted<span class="sr-only">, completed</span></span>
        </li>
        <li class="auth-step relative grid justify-items-start gap-3 max-[29.99rem]:grid-cols-[var(--node)_1fr] max-[29.99rem]:items-center max-[29.99rem]:gap-x-3.5 max-[29.99rem]:pb-5" data-state="current" aria-current="step">
            <span class="auth-step-node grid place-items-center w-(--node) h-(--node) rounded-full"></span>
            <span class="auth-step-label text-(--soft) text-[0.9375rem] leading-[1.35]">Awaiting approval<span class="sr-only">, current step</span></span>
        </li>
        <li class="auth-step relative grid justify-items-start gap-3 max-[29.99rem]:grid-cols-[var(--node)_1fr] max-[29.99rem]:items-center max-[29.99rem]:gap-x-3.5 max-[29.99rem]:pb-5" data-state="upcoming">
            <span class="auth-step-node grid place-items-center w-(--node) h-(--node) rounded-full"></span>
            <span class="auth-step-label text-(--soft) text-[0.9375rem] leading-[1.35]">Access to MyFKLab<span class="sr-only">, not yet available</span></span>
        </li>
    </ol>

    @if ($account)
        <dl class="auth-details grid mt-0 mb-8 mx-0 text-[0.9375rem]" aria-label="Your account">
            <div><dt>Full name</dt><dd>{{ $account['full_name'] }}</dd></div>
            <div><dt>University ID</dt><dd class="auth-code font-medium tracking-[0.01em] font-[family-name:var(--font-mono)]" translate="no">{{ $account['university_id'] }}</dd></div>
            <div><dt>Email</dt><dd translate="no">{{ $account['email'] }}</dd></div>
            <div><dt>Status</dt><dd><span class="auth-badge inline-flex items-center gap-[0.4rem] py-[0.2rem] px-2.5 rounded-full bg-[rgb(143_211_193_/_0.1)] text-(--mint-2) text-[0.8125rem] font-[550]">Pending</span></dd></div>
        </dl>
    @endif

    <a href="{{ route('login') }}" class="auth-submit inline-flex items-center justify-center gap-[0.6rem] w-full min-h-13.5 mt-2 py-0 px-6 rounded-[99px] text-[1rem] font-[620] tracking-[-0.005em] no-underline auth-quiet auth-back">Back to sign in</a>

    <x-slot:footer>
        Faculty of Computing ·
        <span class="auth-foot-long max-[47.99rem]:hidden">Universiti Malaysia Pahang Al-Sultan Abdullah</span><abbr class="auth-foot-short no-underline md:hidden" title="Universiti Malaysia Pahang Al-Sultan Abdullah">UMPSA</abbr>
    </x-slot:footer>
</x-layouts.auth>
