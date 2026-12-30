@use('App\Services\Module1\LocalTime')
@use('Carbon\CarbonInterface')

{{-- One submission in the review queue, on the staff dashboard and in its search results. --}}
@php
    $overdue = $verification->submitted_at->lt(now()->subDays(3));
    $towardsLimit = min(100, round($verification->submitted_at->diffInMinutes(now()) / (3 * 24 * 60) * 100));
    $waited = $verification->submitted_at->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE);
@endphp
<li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 border-t border-hairline px-5 py-3.5 first:border-t-0 sm:grid-cols-[minmax(0,1fr)_10.5rem_auto] md:px-6">
    <div class="flex min-w-0 items-center gap-3">
        <x-ui.avatar :user="$verification->student" />
        <div class="min-w-0">
            <p class="flex min-w-0 items-center gap-2">
                <span class="truncate text-sm font-medium">{{ $verification->student?->full_name }}</span>
                @if ($verification->student)
                    <x-ui.asset-tag label="University ID" class="max-md:hidden">{{ $verification->student->university_id }}</x-ui.asset-tag>
                @endif
            </p>
            {{-- The programme gets its own line and wraps rather than being cut off. --}}
            <p class="mt-0.5 text-xs text-pretty text-ink-faint">{{ $verification->student?->academic_program ?? 'Programme not given' }}</p>
        </div>
    </div>
    <div class="self-start max-sm:col-start-1 max-sm:row-start-2 max-sm:pl-12 sm:pt-0.5">
        <p class="flex items-center justify-between gap-2 text-xs">
            @if ($overdue)
                <x-ui.badge tone="warn">{{ $waited }}<span class="sr-only">, over 3 days</span></x-ui.badge>
            @else
                <span class="num text-ink-soft">{{ $waited }}</span>
            @endif
            @if ($isOldest)
                <span class="font-medium text-warn">Oldest</span>
            @endif
        </p>
        <span class="mt-1.5 block h-1 overflow-hidden rounded-full bg-well" aria-hidden="true">
            <span @class(['block h-full rounded-full', 'bg-warn' => $overdue, 'bg-meter-neutral' => ! $overdue]) style="width: {{ $towardsLimit }}%"></span>
        </span>
        <p class="mt-1.5 text-xs whitespace-nowrap text-ink-faint">Submitted <time datetime="{{ $verification->submitted_at->toIso8601String() }}">{{ LocalTime::format($verification->submitted_at, 'D MMM, h:mm a') }}</time></p>
    </div>
    @if ($canReview)
        <x-ui.button variant="secondary" size="sm" :href="route('m1.verifications.show', $verification)" class="max-sm:row-span-2">Review<span class="sr-only"> {{ $verification->student?->full_name }}</span></x-ui.button>
    @endif
</li>
