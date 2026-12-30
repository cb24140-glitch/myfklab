@use('App\Services\Module1\LocalTime')
@use('App\Models\BorrowingVerification', 'Verification')
@use('App\Services\Module1\BorrowingEligibility', 'Eligibility')

{{--
    Student dashboard: a personal workspace, not an analytics page. A warm welcome with the student's own
    details, then one plain answer to "can I borrow?" with the three steps drawn as a journey, then their
    earlier submissions and what the lab team knows about them. Once borrowing verification is approved, a
    badge in the welcome replaces the journey.
--}}
@php
    $current = $verifications->first();
    $earlier = $verifications->skip(1);
    $status = $current?->verification_status;
    $verified = $eligibility === Eligibility::ELIGIBLE;
    $label = fn (?string $value) => $value === Verification::STATUS_REJECTED ? 'Not approved' : $value;
    $date = fn ($moment) => LocalTime::format($moment, 'D MMM YYYY');
    // Greet by the given name: what comes before a patronymic (bin, binti, a/l, a/p and similar). Without one,
    // the full name, since the first word alone ("Nur", "Siti", "Lim") is often not how the person is addressed.
    $fullName = trim($student->full_name);
    $greetingName = trim(preg_split('/\s+(?:bin|binti|bte|bt|a\/l|a\/p|s\/o|d\/o)\s+/iu', $fullName, 2)[0]) ?: $fullName;
    $welcomeLine = collect([$greetingName !== $fullName ? $fullName : null, $student->study_level])->filter()->implode(' · ');

    [$headline, $detail] = match ($eligibility) {
        Eligibility::PENDING => [
            'Your documents are with Lab Technical Staff.',
            'Submitted '.$current?->submitted_at?->diffForHumans().'. You can borrow equipment once a staff member approves them.',
        ],
        Eligibility::REJECTED => [
            'Your documents need to be submitted again.',
            'Your latest verification was not approved'.($current?->reviewer ? ' by '.$current->reviewer->full_name : '').'. Read the remarks, then submit new documents.',
        ],
        default => [
            'Submit your documents to start borrowing.',
            'A Lab Technical Staff member checks your student ID card and course enrolment slip. Once they approve them, you can borrow lab equipment.',
        ],
    };

    $steps = [
        [
            'label' => $current ? 'Documents submitted' : 'Submit your documents',
            'detail' => $current ? $date($current->submitted_at) : 'Student ID card and enrolment slip',
            'state' => $current ? 'done' : 'current',
        ],
        [
            'label' => 'Staff review',
            'detail' => match (true) {
                ! $current => 'Lab Technical Staff check them',
                $status === Verification::STATUS_PENDING => 'In progress',
                default => 'Reviewed '.$date($current->reviewed_at),
            },
            'state' => match (true) {
                ! $current => 'next',
                $status === Verification::STATUS_PENDING => 'current',
                default => 'done',
            },
        ],
        [
            'label' => $status === Verification::STATUS_REJECTED ? 'Not approved' : 'Ready to borrow',
            'detail' => match ($status) {
                Verification::STATUS_REJECTED => 'Submit new documents',
                default => 'After approval',
            },
            'state' => match ($status) {
                Verification::STATUS_REJECTED => 'stopped',
                default => 'next',
            },
        ],
    ];
    $stepsDone = collect($steps)->where('state', 'done')->count();

    $contact = collect([$student->emergency_contact_name, $student->emergency_contact_phone])->filter()->implode(' · ');
    $missing = blank($student->phone_number) || $contact === '';
    $about = [
        'Your studies' => [
            'Academic programme' => $student->academic_program,
            'Study level' => $student->study_level,
        ],
        'How the lab team reaches you' => [
            'Email' => $student->email,
            'Phone number' => $student->phone_number,
            'Emergency contact' => $contact,
        ],
    ];
@endphp

<x-layouts.workspace title="Dashboard" current="dashboard">
    {{-- 1. Welcome: who is signed in, and the account they hold --}}
    <header class="rounded-2xl bg-accent-soft px-5 py-6 sm:px-8 sm:py-8 lg:px-10" data-enter>
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-5">
            <div class="flex min-w-0 items-center gap-4 sm:gap-6">
                <x-ui.avatar :user="$student" size="xl" loading="eager" class="max-sm:hidden" />
                <div class="min-w-0">
                    <h1 class="font-display text-3xl leading-tight text-balance sm:text-4xl">Welcome back, {{ $greetingName }}.</h1>
                    @if ($welcomeLine !== '')
                        <p class="mt-1.5 text-sm text-ink-soft sm:text-base">{{ $welcomeLine }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-ui.asset-tag label="University ID">{{ $student->university_id }}</x-ui.asset-tag>
                        <x-ui.badge :status="$student->account_status"><span class="sr-only">Account </span>{{ $student->account_status }}</x-ui.badge>
                        @if ($verified)
                            <x-ui.badge tone="ok">Borrowing Verified</x-ui.badge>
                        @endif
                    </div>
                </div>
            </div>
            @if ($links['profile'])
                <x-ui.button variant="secondary" icon="user" :href="$links['profile']" class="max-sm:w-full">My profile</x-ui.button>
            @endif
        </div>
    </header>

    {{-- 2. Borrowing status until it is approved: the answer, the journey, and the next action --}}
    @unless ($verified)
        <section id="verification" class="mt-6 scroll-mt-24 rounded-2xl bg-sheet px-5 py-6 shadow-raise sm:px-8 sm:py-8 lg:mt-8 lg:px-10" aria-labelledby="borrowing-status">
            <div class="flex flex-wrap items-start justify-between gap-x-8 gap-y-4">
                <div class="min-w-0 max-w-[62ch]">
                    <h2 id="borrowing-status" class="font-display text-2xl text-balance text-ink sm:text-3xl">{{ $headline }}</h2>
                    <p class="mt-2 text-sm text-ink-soft sm:text-base">{{ $detail }}</p>
                </div>
                @if ($current)
                    <x-ui.badge :status="$status">{{ $label($status) }}</x-ui.badge>
                @endif
            </div>

            @if ($status === Verification::STATUS_REJECTED && $current->review_remarks)
                <figure class="mt-5 max-w-[62ch] rounded-lg bg-bad-soft px-4 py-3">
                    <figcaption class="text-xs font-medium text-bad">Remarks{{ $current->reviewer ? ' from '.$current->reviewer->full_name : '' }}</figcaption>
                    <blockquote class="mt-1 text-sm whitespace-pre-line text-ink">{{ $current->review_remarks }}</blockquote>
                </figure>
            @endif

            <div class="mt-8">
                <p class="text-xs font-medium text-ink-faint" id="progress-label">Progress <span class="num">{{ $stepsDone }} of {{ count($steps) }}</span></p>
                {{-- A vertical list on phones, so each label stays on one line beside its node; a row from 40rem. --}}
                <ol class="mt-4 grid sm:grid-cols-3 sm:gap-4" aria-labelledby="progress-label">
                    @foreach ($steps as $step)
                        <li class="relative flex min-w-0 gap-3 pb-5 last:pb-0 sm:block sm:pb-0" @if ($step['state'] === 'current') aria-current="step" @endif>
                            @unless ($loop->last)
                                <span @class([
                                    'absolute top-9 bottom-1 left-[0.9375rem] w-0.5 rounded-full sm:top-4 sm:bottom-auto sm:left-10 sm:right-2 sm:h-0.5 sm:w-auto',
                                    'bg-accent' => $step['state'] === 'done',
                                    'bg-hairline-strong' => $step['state'] !== 'done',
                                ]) aria-hidden="true"></span>
                            @endunless
                            <span @class([
                                'relative grid size-8 flex-none place-items-center rounded-full text-xs font-semibold',
                                'bg-accent text-on-accent' => $step['state'] === 'done',
                                'bg-warn-soft text-warn ring-2 ring-warn/40' => $step['state'] === 'current',
                                'bg-bad text-white' => $step['state'] === 'stopped',
                                'bg-well text-ink-faint' => $step['state'] === 'next',
                            ]) aria-hidden="true">
                                @if ($step['state'] === 'done')
                                    <x-ui.icon name="check" :size="15" />
                                @elseif ($step['state'] === 'stopped')
                                    <x-ui.icon name="x" :size="15" />
                                @else
                                    <span class="num">{{ $loop->iteration }}</span>
                                @endif
                            </span>
                            <span class="block min-w-0 pt-1.5 sm:pt-0">
                                <span class="block text-sm font-medium text-balance sm:mt-3">{{ $step['label'] }}<span class="sr-only">, {{ ['done' => 'done', 'current' => 'in progress', 'stopped' => 'stopped', 'next' => 'not yet'][$step['state']] }}</span></span>
                                <span class="mt-0.5 block text-xs text-ink-faint">{{ $step['detail'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if ($links['verification'])
                <div class="mt-8 flex flex-wrap gap-2 border-t border-hairline pt-6">
                    @if (! $current || $status === Verification::STATUS_REJECTED)
                        <x-ui.button icon="upload" :href="$links['verification']">{{ $current ? 'Submit new documents' : 'Submit documents' }}</x-ui.button>
                    @else
                        <x-ui.button variant="secondary" icon-right="arrow-right" :href="$links['verification']">View submission</x-ui.button>
                    @endif
                </div>
            @endif
        </section>
    @endunless

    <div @class(['mt-6 grid items-start gap-6 lg:mt-8 lg:gap-8', 'lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]' => $earlier->isNotEmpty()])>
        {{-- 3. History: what happened to earlier documents --}}
        @if ($earlier->isNotEmpty())
            <section aria-labelledby="history-title" class="px-1">
                <h2 id="history-title" class="font-display text-xl">Earlier submissions</h2>
                <p class="mt-1 text-sm text-ink-faint">What happened to your previous documents, newest first</p>
                <ol class="mt-5 grid">
                    @foreach ($earlier as $verification)
                        @php($outcome = $verification->verification_status)
                        <li class="relative grid grid-cols-[0.875rem_minmax(0,1fr)] gap-x-4 pb-6 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute top-5 bottom-0 left-[0.40625rem] w-px bg-hairline-strong" aria-hidden="true"></span>
                            @endunless
                            <span @class([
                                'relative mt-1 block size-3.5 rounded-full ring-4 ring-canvas',
                                'bg-ok' => $outcome === Verification::STATUS_APPROVED,
                                'bg-bad' => $outcome === Verification::STATUS_REJECTED,
                                'bg-warn' => $outcome === Verification::STATUS_PENDING,
                            ]) aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span class="text-sm font-medium">Submitted <time datetime="{{ $verification->submitted_at->toIso8601String() }}">{{ $date($verification->submitted_at) }}</time></span>
                                    <x-ui.badge :status="$outcome">{{ $label($outcome) }}</x-ui.badge>
                                </p>
                                <p class="mt-0.5 text-xs text-ink-faint">
                                    @if ($verification->reviewed_at)
                                        Reviewed {{ $date($verification->reviewed_at) }}@if ($verification->reviewer) by {{ $verification->reviewer->full_name }}@endif
                                    @else
                                        Waiting for review
                                    @endif
                                </p>
                                @if ($verification->review_remarks)
                                    <p class="mt-2 max-w-[62ch] text-sm whitespace-pre-line text-ink-soft">“{{ $verification->review_remarks }}”</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- 4. About you: studies and contact details, with what is missing --}}
        <section aria-labelledby="about-title" class="rounded-2xl bg-sheet px-5 py-6 shadow-raise sm:px-8">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2 id="about-title" class="font-display text-xl">About you</h2>
                <p class="text-xs text-ink-faint">{{ $missing ? 'Add what is missing so the lab team can reach you.' : 'What the lab team sees about you.' }}</p>
            </div>
            <div class="mt-5 grid gap-6 sm:grid-cols-2 sm:gap-8">
                @foreach ($about as $group => $rows)
                    <div class="min-w-0">
                        <h3 class="text-xs font-medium text-ink-faint">{{ $group }}</h3>
                        <dl class="mt-2 grid gap-3">
                            @foreach ($rows as $term => $value)
                                <div class="min-w-0">
                                    <dt class="text-xs text-ink-faint">{{ $term }}</dt>
                                    <dd @class(['text-sm break-words', 'text-ink-faint' => blank($value), 'num' => $term === 'Phone number' && filled($value)]) @if ($term === 'Email') translate="no" @endif>{{ filled($value) ? $value : 'Not added' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>
            @if ($links['profile'])
                <div class="mt-6 border-t border-hairline pt-5">
                    <x-ui.button :variant="$missing ? 'secondary' : 'ghost'" size="sm" icon-right="arrow-right" :href="$links['profile']">{{ $missing ? 'Complete in My profile' : 'Edit in My profile' }}</x-ui.button>
                </div>
            @endif
        </section>
    </div>

    @foreach ($sections as $section)
        <div class="mt-6 lg:mt-8">@include($section['view'], $section['data'])</div>
    @endforeach
</x-layouts.workspace>
