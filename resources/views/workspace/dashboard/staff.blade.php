@use('Carbon\CarbonInterface')
@use('App\Models\BorrowingVerification', 'Verification')
@use('App\Services\Module1\EquipmentAvailability')

{{--
    Lab Technical Staff dashboard: an operational workspace. A readout strip gives the workload at a glance;
    the review queue leads, each row showing how far it is towards the 3-day mark; the equipment panel
    beside it shows what can go out, where it is, and who registers it.
--}}
@php
    $equipmentCount = (int) $availability->sum('total');
    $oldest = $queue->first();
    // Availability is free text (DATABASE_SCHEMA.md, note 7); "Available" is the value the meter counts.
    $isAvailable = fn ($row): bool => strcasecmp(trim($row->equipment_availability_status), EquipmentAvailability::AVAILABLE) === 0;
    $availableCount = (int) $availability->filter($isAvailable)->sum('total');
    $statusBar = fn ($row): string => match (true) {
        $isAvailable($row) => 'bg-meter',
        strcasecmp(trim($row->equipment_availability_status), EquipmentAvailability::ON_LOAN) === 0 => 'bg-warn',
        strcasecmp(trim($row->equipment_availability_status), EquipmentAvailability::UNDER_MAINTENANCE) === 0 => 'bg-bad',
        default => 'bg-meter-neutral',
    };
    $availabilityRows = $availability->sortByDesc(fn ($row) => [$isAvailable($row), $row->total])->values();
    $overdueAfter = now()->subDays(3);

    $summary = trans_choice('{0} No verifications are waiting for review.|{1} 1 verification is waiting for your review.|[2,*] :count verifications are waiting for your review.', $queueCount)
        .($waitingOverThreeDays ? ' '.trans_choice('{1} 1 has waited more than 3 days.|[2,*] :count have waited more than 3 days.', $waitingOverThreeDays) : '');

    $decided = (int) ($verificationSummary[Verification::STATUS_APPROVED] ?? 0) + (int) ($verificationSummary[Verification::STATUS_REJECTED] ?? 0);
    $verificationTotal = (int) $verificationSummary->sum();
    $labMax = max(1, (int) $labs->max('total'));
    $registrationMax = max(1, (int) $registrations->max('total'));
@endphp

<x-layouts.workspace title="Dashboard" current="dashboard">
    <x-ui.page-header title="Lab operations" :description="$summary">
        @if ($links['qr-lookup'] || $links['register'])
            <x-slot:actions>
                @if ($links['qr-lookup'])
                    <x-ui.button variant="secondary" icon="qr-code" :href="$links['qr-lookup']" class="max-sm:hidden">Look up a QR code</x-ui.button>
                @endif
                @if ($links['register'])
                    <x-ui.button icon="plus" :href="$links['register']">Register equipment</x-ui.button>
                @endif
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($links['register'])
        @push('bar-actions')
            <x-ui.button size="sm" icon="plus" :href="$links['register']">Register equipment</x-ui.button>
        @endpush
    @endif

    {{-- 1. Workload readout --}}
    <section class="grid grid-cols-2 overflow-hidden rounded-xl bg-sheet shadow-raise lg:grid-cols-4" aria-label="Workload">
        <div class="border-hairline p-4 sm:p-5 max-lg:border-b lg:border-r">
            <p class="text-xs font-medium text-ink-faint">Waiting for review</p>
            <p class="num mt-2 text-3xl leading-none font-medium tracking-tight">{{ $queueCount }}</p>
            <p class="mt-2 text-xs text-ink-faint">{{ $oldest ? 'Oldest '.$oldest->submitted_at->diffForHumans() : 'Queue is clear' }}</p>
        </div>
        <div class="border-l border-hairline p-4 sm:p-5 max-lg:border-b lg:border-r lg:border-l-0">
            <p class="text-xs font-medium text-ink-faint">Waited over 3 days</p>
            <p @class(['num mt-2 text-3xl leading-none font-medium tracking-tight', 'text-warn' => $waitingOverThreeDays])>{{ $waitingOverThreeDays }}</p>
            <p class="mt-2 text-xs text-ink-faint">{{ $waitingOverThreeDays ? 'Review these first' : 'None overdue' }}</p>
        </div>
        <div class="border-hairline p-4 sm:p-5 lg:border-r">
            <p class="text-xs font-medium text-ink-faint">Equipment available now</p>
            <p class="mt-2 leading-none"><span class="num text-3xl font-medium tracking-tight">{{ $availableCount }}</span> <span class="num text-sm text-ink-faint">of {{ $equipmentCount }}</span></p>
            @if ($equipmentCount)
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-meter-track" role="meter" aria-label="Equipment available now" aria-valuemin="0" aria-valuemax="{{ $equipmentCount }}" aria-valuenow="{{ $availableCount }}" aria-valuetext="{{ $availableCount }} of {{ $equipmentCount }} items available">
                    <span class="block h-full rounded-full bg-meter" style="width: {{ round($availableCount / $equipmentCount * 100, 1) }}%"></span>
                </div>
            @else
                <p class="mt-2 text-xs text-ink-faint">Nothing registered yet</p>
            @endif
        </div>
        <div class="border-hairline p-4 sm:p-5 max-lg:border-l">
            <p class="text-xs font-medium text-ink-faint">Verifications decided</p>
            <p class="num mt-2 text-3xl leading-none font-medium tracking-tight">{{ $decided }}</p>
            <p class="mt-2 text-xs text-ink-faint">
                <span class="num">{{ (int) ($verificationSummary[Verification::STATUS_APPROVED] ?? 0) }}</span> approved ·
                <span class="num">{{ (int) ($verificationSummary[Verification::STATUS_REJECTED] ?? 0) }}</span> not approved
            </p>
        </div>
    </section>

    <div class="mt-6 grid items-start gap-6 lg:mt-8 xl:grid-cols-12 xl:gap-8">
        <div class="grid min-w-0 gap-6 lg:gap-8 xl:col-span-8">
            {{-- 2. The work: verifications to review, oldest first --}}
            <x-ui.card id="reviews" class="scroll-mt-24" title="Review queue" description="Borrowing verification documents, oldest first. The bar fills towards 3 days." flush>
                @if ($links['verifications'] && $queueCount)
                    <x-slot:actions>
                        <x-ui.button variant="ghost" size="sm" icon-right="arrow-right" :href="$links['verifications']">All reviews</x-ui.button>
                    </x-slot:actions>
                @endif

                @if ($queue->isEmpty())
                    <x-ui.empty-state icon="clipboard-check" title="No verifications waiting">New submissions from students appear here, oldest first.</x-ui.empty-state>
                @else
                    <ul>
                        @foreach ($queue as $verification)
                            @php
                                $overdue = $verification->submitted_at->lt($overdueAfter);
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
                                        @if ($loop->first && $queueCount > 1)
                                            <span class="font-medium text-warn">Oldest</span>
                                        @endif
                                    </p>
                                    <span class="mt-1.5 block h-1 overflow-hidden rounded-full bg-well" aria-hidden="true">
                                        <span @class(['block h-full rounded-full', 'bg-warn' => $overdue, 'bg-meter-neutral' => ! $overdue]) style="width: {{ $towardsLimit }}%"></span>
                                    </span>
                                    <p class="mt-1.5 text-xs whitespace-nowrap text-ink-faint">Submitted <time datetime="{{ $verification->submitted_at->toIso8601String() }}">{{ $verification->submitted_at->isoFormat('D MMM, h:mm a') }}</time></p>
                                </div>
                                @if ($links['review'])
                                    <x-ui.button variant="secondary" size="sm" :href="route('m1.verifications.show', $verification)" class="max-sm:row-span-2">Review<span class="sr-only"> {{ $verification->student?->full_name }}</span></x-ui.button>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <p class="card-foot">
                        @if ($queueCount > $queue->count())
                            Showing the {{ $queue->count() }} oldest of {{ $queueCount }} waiting
                        @else
                            {{ trans_choice('{1} 1 waiting|[2,*] :count waiting', $queueCount) }} · oldest submitted {{ $oldest->submitted_at->diffForHumans() }}
                        @endif
                    </p>
                @endif
            </x-ui.card>

            {{-- 3. What was added to the register last --}}
            <section aria-labelledby="latest-title">
                <div class="flex items-center justify-between gap-3 px-1">
                    <h2 id="latest-title" class="font-display text-xl">Latest registrations</h2>
                    @if ($links['equipment'] && $latest->isNotEmpty())
                        <x-ui.button variant="ghost" size="sm" icon-right="arrow-right" :href="$links['equipment']">Equipment register</x-ui.button>
                    @endif
                </div>
                @if ($latest->isEmpty())
                    <p class="mt-3 rounded-lg border border-dashed border-hairline-strong px-5 py-6 text-sm text-ink-soft">No equipment registered yet. Equipment appears here as soon as it is registered.</p>
                @else
                    <ul class="mt-3 border-t border-hairline">
                        @foreach ($latest as $item)
                            <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 border-b border-hairline px-1 py-3 sm:grid-cols-[auto_minmax(0,1fr)_auto]">
                                <x-ui.asset-tag label="QR reference" class="justify-self-start">{{ $item->equipment_QrCode }}</x-ui.asset-tag>
                                <p class="min-w-0 text-sm max-sm:col-span-2 max-sm:row-start-2">
                                    @if ($links['item'])
                                        <a href="{{ route('m1.equipment.show', $item) }}" class="font-medium hover:underline">{{ $item->equipment_name }}</a>
                                    @else
                                        <span class="font-medium">{{ $item->equipment_name }}</span>
                                    @endif
                                    <span class="block truncate text-xs text-ink-faint">{{ $item->venue?->venue_name }}@if ($item->registrar) · registered by {{ $item->registrar->full_name }}@endif</span>
                                </p>
                                <x-ui.badge :status="$item->equipment_availability_status" class="max-sm:col-start-2 max-sm:row-start-1" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- 4. Equipment panel --}}
        <aside class="grid min-w-0 gap-6 rounded-xl bg-well/70 p-5 sm:p-6 xl:col-span-4" aria-labelledby="equipment-title">
            <div>
                <h2 id="equipment-title" class="font-display text-xl">Equipment availability</h2>
                <p class="mt-1 text-xs text-ink-faint">{{ trans_choice('{0} Nothing registered yet|{1} 1 registered item|[2,*] :count registered items', $equipmentCount) }}</p>

                @if ($equipmentCount === 0)
                    <p class="mt-4 text-sm text-ink-soft">No equipment registered. Registered items and their availability appear here.</p>
                @else
                    <div class="mt-4 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-meter-track" role="img" aria-label="Equipment by availability" aria-describedby="availability-legend">
                        @foreach ($availabilityRows as $row)
                            <span class="{{ $statusBar($row) }} block h-full first:rounded-l-full last:rounded-r-full" style="width: {{ round($row->total / $equipmentCount * 100, 1) }}%"></span>
                        @endforeach
                    </div>
                    <ul id="availability-legend" class="mt-4 grid gap-2.5">
                        @foreach ($availabilityRows as $row)
                            <li class="flex items-center gap-2.5 text-sm">
                                <span class="{{ $statusBar($row) }} block size-2 flex-none rounded-full" aria-hidden="true"></span>
                                <span class="flex-1 text-ink-soft">{{ $row->equipment_availability_status }}</span>
                                <span class="num font-medium">{{ $row->total }}</span>
                                <span class="num w-10 text-right text-xs text-ink-faint">{{ round($row->total / $equipmentCount * 100) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($labs->isNotEmpty())
                <div class="border-t border-hairline-strong pt-5">
                    <h3 class="text-sm font-medium">By lab</h3>
                    <ul class="mt-3 grid gap-3">
                        @foreach ($labs as $lab)
                            <li class="grid gap-1.5">
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate text-ink-soft">{{ $lab->venue_name }}</span>
                                    <span class="num font-medium">{{ $lab->total }}</span>
                                </div>
                                <span class="block h-1 rounded-full bg-sheet" aria-hidden="true">
                                    <span class="block h-full rounded-full bg-meter-neutral" style="width: {{ round($lab->total / $labMax * 100) }}%"></span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="border-t border-hairline-strong pt-5">
                <h3 class="text-sm font-medium">Registrations by staff member</h3>
                <p class="mt-0.5 text-xs text-ink-faint">Units in the register, by who registered them</p>
                @if ($registrations->isEmpty())
                    <p class="mt-3 text-sm text-ink-soft">Each registration is credited to the staff member who made it.</p>
                @else
                    <ul class="mt-3 grid gap-3">
                        @foreach ($registrations as $row)
                            <li class="grid gap-1.5">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="flex min-w-0 items-center gap-2">
                                        <x-ui.avatar :user="$row" size="xs" />
                                        <span class="truncate text-ink-soft">{{ $row->full_name }}</span>
                                    </span>
                                    <span class="num font-medium">{{ $row->total }}</span>
                                </div>
                                <span class="block h-1 rounded-full bg-sheet" aria-hidden="true">
                                    <span class="block h-full rounded-full bg-meter-neutral" style="width: {{ round($row->total / $registrationMax * 100) }}%"></span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($verificationTotal)
                <p class="border-t border-hairline-strong pt-4 text-xs text-ink-faint">
                    {{ trans_choice('{1} 1 borrowing verification|[2,*] :count borrowing verifications', $verificationTotal) }} submitted in total.
                </p>
            @endif
        </aside>
    </div>

    @foreach ($sections as $section)
        <div class="mt-6 lg:mt-8">@include($section['view'], $section['data'])</div>
    @endforeach
</x-layouts.workspace>
