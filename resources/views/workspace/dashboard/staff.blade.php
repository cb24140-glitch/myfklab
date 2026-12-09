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

    // Availability donut: each status is an arc whose length is its exact share of all items (pathLength 100).
    $statusStroke = fn ($row): string => match ($statusBar($row)) {
        'bg-meter' => 'stroke-meter',
        'bg-warn' => 'stroke-warn',
        'bg-bad' => 'stroke-bad',
        default => 'stroke-meter-neutral',
    };
    $arcs = [];
    $start = 0.0;
    foreach ($equipmentCount ? $availabilityRows : [] as $row) {
        $share = $row->total / $equipmentCount * 100;
        // A hairline gap separates arcs; it is taken from the arc's end, so where each arc starts stays exact.
        $gap = $availabilityRows->count() > 1 && $share > 1.2 ? 0.6 : 0;
        $arcs[] = ['row' => $row, 'share' => $share, 'start' => $start, 'length' => $share - $gap];
        $start += $share;
    }
    $availablePercent = $equipmentCount ? round($availableCount / $equipmentCount * 100) : 0;
    $donutSummary = $availabilityRows->map(fn ($row) => $row->total.' '.$row->equipment_availability_status.' ('.round($row->total / max(1, $equipmentCount) * 100).'%)')->implode(', ');

    // Equipment by lab: horizontal bars scaled to the largest lab, value printed at the end of each row.
    $labRow = 40;
    $labSummary = $labs->map(fn ($lab) => $lab->venue_name.': '.$lab->total)->implode(', ');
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
                    <div class="mt-5 flex items-center gap-5">
                        <figure class="relative size-28 flex-none">
                            <svg viewBox="0 0 120 120" class="size-full -rotate-90" role="img" aria-labelledby="availability-chart-title">
                                <title id="availability-chart-title">Equipment by availability: {{ $donutSummary }}.</title>
                                <circle cx="60" cy="60" r="48" fill="none" stroke-width="14" class="stroke-meter-track" />
                                @foreach ($arcs as $arc)
                                    <circle cx="60" cy="60" r="48" fill="none" stroke-width="14" pathLength="100"
                                        class="{{ $statusStroke($arc['row']) }}"
                                        stroke-dasharray="{{ round($arc['length'], 3) }} {{ round(100 - $arc['length'], 3) }}"
                                        stroke-dashoffset="{{ round(-$arc['start'], 3) }}" />
                                @endforeach
                            </svg>
                            <figcaption class="absolute inset-0 grid place-content-center text-center" aria-hidden="true">
                                <span class="num text-xl leading-none font-semibold">{{ $availablePercent }}%</span>
                                <span class="mt-1 text-[0.6875rem] leading-none text-ink-faint">available</span>
                            </figcaption>
                        </figure>
                        <ul id="availability-legend" class="grid min-w-0 flex-1 gap-2.5">
                            @foreach ($availabilityRows as $row)
                                <li class="flex items-center gap-2.5 text-sm">
                                    <span class="{{ $statusBar($row) }} block size-2 flex-none rounded-full" aria-hidden="true"></span>
                                    <span class="flex-1 text-ink-soft">{{ $row->equipment_availability_status }}</span>
                                    <span class="num font-medium">{{ $row->total }}</span>
                                    <span class="num w-10 text-right text-xs text-ink-faint">{{ round($row->total / $equipmentCount * 100) }}%</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            @if ($labs->isNotEmpty())
                <div class="border-t border-hairline-strong pt-5">
                    <h3 class="text-sm font-medium">Equipment by lab</h3>
                    <svg class="mt-3 block w-full overflow-visible" height="{{ $labs->count() * $labRow - 8 }}" role="img" aria-labelledby="labs-chart-title">
                        <title id="labs-chart-title">Equipment by lab, in registered units: {{ $labSummary }}.</title>
                        @foreach ($labs as $i => $lab)
                            @php($y = $i * $labRow)
                            <g>
                                @if (mb_strlen($lab->venue_name) > 30)<title>{{ $lab->venue_name }}</title>@endif
                                <text x="0" y="{{ $y + 13 }}" class="fill-ink-soft text-sm">{{ \Illuminate\Support\Str::limit($lab->venue_name, 30) }}</text>
                                <text x="100%" y="{{ $y + 13 }}" text-anchor="end" class="num fill-ink text-sm font-medium">{{ $lab->total }}</text>
                                <rect x="0" y="{{ $y + 21 }}" width="100%" height="8" rx="4" class="fill-sheet" />
                                @if ($lab->total > 0)
                                    <rect x="0" y="{{ $y + 21 }}" width="{{ round($lab->total / $labMax * 100, 2) }}%" height="8" rx="4" class="fill-meter-neutral" />
                                @endif
                            </g>
                        @endforeach
                    </svg>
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
