@use('App\Models\User')

{{--
    System Administrator dashboard: a command centre. A navy band states the approval picture and holds
    the primary actions; the decision queue and the decision log follow, with shortcuts and the role
    distribution beside them.
--}}
@php
    $count = fn (string $role, string $status): int => (int) $accounts->where('role', $role)->where('account_status', $status)->sum('total');
    $statuses = [
        User::STATUS_APPROVED => ['label' => 'Approved', 'bar' => 'bg-ok', 'text' => 'can sign in'],
        User::STATUS_PENDING => ['label' => 'Pending', 'bar' => 'bg-warn', 'text' => 'waiting for a decision'],
        User::STATUS_REJECTED => ['label' => 'Not approved', 'bar' => 'bg-bad', 'text' => 'cannot sign in'],
    ];
    $byStatus = collect($statuses)->map(fn (array $meta, string $status): array => $meta + ['total' => (int) $accounts->where('account_status', $status)->sum('total')]);
    $byRole = collect(User::ROLES)->map(fn (string $role): array => [
        'role' => $role,
        'counts' => collect(array_keys($statuses))->mapWithKeys(fn (string $status) => [$status => $count($role, $status)]),
    ])->map(fn (array $row): array => $row + ['total' => $row['counts']->sum()]);
    $accountCount = (int) $accounts->sum('total');
    $percent = fn (int $value): float => $accountCount ? round($value / $accountCount * 100, 1) : 0;
    $reviewPending = $pendingCount && $links['pending'];
    $oldestPending = $pending->first();

    $shortcuts = array_values(array_filter([
        $links['pending'] ? ['icon' => 'user-check', 'label' => 'Pending accounts', 'detail' => trans_choice('{0} None waiting|{1} 1 waiting|[2,*] :count waiting', $pendingCount), 'url' => $links['pending']] : null,
        $links['create'] ? ['icon' => 'plus', 'label' => 'Add a user', 'detail' => 'Approved straight away', 'url' => $links['create']] : null,
        $links['users'] ? ['icon' => 'users', 'label' => 'All accounts', 'detail' => 'Search, edit and remove', 'url' => $links['users']] : null,
        $links['profile'] ? ['icon' => 'user', 'label' => 'My profile', 'detail' => 'Your details and password', 'url' => $links['profile']] : null,
    ]));
@endphp

<x-layouts.workspace title="Dashboard" current="dashboard">
    {{-- 1. Command band: what needs a decision, the state of every account, the primary actions --}}
    <header class="surface-navy rounded-xl px-5 py-6 sm:px-7 sm:py-7 lg:px-8" data-enter>
        <div class="flex flex-wrap items-start justify-between gap-x-8 gap-y-5">
            <div class="min-w-0">
                <h1 class="font-display text-3xl leading-tight text-balance sm:text-4xl">Accounts overview</h1>
                <p class="mt-2 max-w-[56ch] text-sm text-ink-soft sm:text-base">
                    {{ trans_choice('{0} No accounts are waiting for approval.|{1} 1 account is waiting for your approval.|[2,*] :count accounts are waiting for your approval.', $pendingCount) }}
                    @if ($oldestPending)
                        <span class="text-ink-faint">The oldest registered {{ $oldestPending->created_at->diffForHumans() }}.</span>
                    @endif
                </p>
            </div>
            @if ($reviewPending || $links['create'])
                <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                    @if ($reviewPending)
                        <x-ui.button icon="user-check" :href="$links['pending']" class="max-sm:flex-1">Review pending accounts</x-ui.button>
                    @endif
                    @if ($links['create'])
                        <x-ui.button variant="secondary" icon="plus" :href="$links['create']" class="max-sm:flex-1">Add user</x-ui.button>
                    @endif
                </div>
            @endif
        </div>

        <div class="mt-7 border-t border-hairline pt-5">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2 class="text-sm font-medium" id="by-status">All accounts by status</h2>
                <p class="text-xs text-ink-faint">{{ trans_choice('{0} No accounts yet|{1} 1 account across all roles|[2,*] :count accounts across all roles', $accountCount) }}. Deleted accounts are not counted.</p>
            </div>
            <div class="mt-3 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-meter-track" role="img" aria-labelledby="by-status" aria-describedby="by-status-legend">
                @foreach ($byStatus as $row)
                    @if ($row['total'])
                        <span class="{{ $row['bar'] }} block h-full first:rounded-l-full last:rounded-r-full" style="width: {{ $percent($row['total']) }}%"></span>
                    @endif
                @endforeach
            </div>
            <ul id="by-status-legend" class="mt-4 grid gap-x-8 gap-y-3 sm:grid-cols-3">
                @foreach ($byStatus as $status => $row)
                    <li class="flex items-baseline gap-2.5">
                        <span class="{{ $row['bar'] }} block size-2 flex-none translate-y-[-1px] rounded-full" aria-hidden="true"></span>
                        <span class="num text-2xl leading-none font-medium tracking-tight @if ($status === User::STATUS_PENDING && $row['total']) text-warn @endif">{{ $row['total'] }}</span>
                        <span class="min-w-0 text-sm">
                            <span class="text-ink">{{ $row['label'] }}</span>
                            <span class="text-ink-faint">· {{ $row['text'] }} · <span class="num">{{ $percent($row['total']) }}%</span></span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </header>

    {{-- Queue, side column, decision log: on desktop the side column spans both rows beside the other two;
         on phones the shortcuts follow the queue directly. --}}
    <div class="mt-6 grid items-start gap-6 lg:mt-8 lg:grid-cols-12 lg:gap-8">
        {{-- 2. The decisions waiting --}}
        <x-ui.card id="approvals" class="min-w-0 scroll-mt-24 lg:col-span-8 lg:row-start-1" title="Awaiting your decision" description="Student registrations, oldest first" flush>
            @if ($pendingCount)
                <x-slot:actions>
                    <x-ui.badge tone="warn">{{ $pendingCount }} waiting</x-ui.badge>
                </x-slot:actions>
            @endif

            @if ($pending->isEmpty())
                <x-ui.empty-state icon="user-check" title="No accounts waiting">New student registrations appear here for approval.</x-ui.empty-state>
            @else
                <ul>
                    @foreach ($pending as $account)
                        <li class="flex items-center gap-4 border-t border-hairline px-5 py-3.5 first:border-t-0 md:px-6">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <x-ui.avatar :user="$account" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">{{ $account->full_name }}</p>
                                    <p class="truncate text-xs text-ink-faint">
                                        <span class="xl:hidden">{{ $account->created_at->diffForHumans() }} · </span>{{ collect([$account->academic_program, $account->study_level])->filter()->implode(' · ') ?: $account->email }}
                                    </p>
                                </div>
                            </div>
                            <x-ui.asset-tag label="University ID" class="max-md:hidden">{{ $account->university_id }}</x-ui.asset-tag>
                            <time datetime="{{ $account->created_at->toIso8601String() }}" @class(['num w-24 text-right text-xs max-xl:hidden', 'font-medium text-warn' => $loop->first && $pendingCount > 1, 'text-ink-faint' => ! ($loop->first && $pendingCount > 1)])>{{ $account->created_at->diffForHumans() }}</time>
                            @if ($links['review'])
                                <x-ui.button variant="secondary" size="sm" :href="route('m1.users.show', $account)">Review<span class="sr-only"> {{ $account->full_name }}</span></x-ui.button>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($pendingCount > $pending->count())
                    <p class="card-foot">
                        Showing the {{ $pending->count() }} oldest of {{ $pendingCount }} waiting
                        @if ($links['pending'])
                            · <a href="{{ $links['pending'] }}" class="font-medium text-ink hover:underline">See all</a>
                        @endif
                    </p>
                @endif
            @endif
        </x-ui.card>

        <aside class="grid min-w-0 gap-6 lg:col-span-4 lg:col-start-9 lg:row-span-2 lg:row-start-1 lg:gap-8" aria-label="Shortcuts and accounts by role">
            {{-- 3. Shortcuts --}}
            @if ($shortcuts)
                <nav aria-labelledby="shortcuts-title">
                    <h2 id="shortcuts-title" class="px-1 font-display text-xl">Shortcuts</h2>
                    <ul class="mt-3 overflow-hidden rounded-lg bg-sheet shadow-raise">
                        @foreach ($shortcuts as $shortcut)
                            <li class="border-t border-hairline first:border-t-0">
                                <a href="{{ $shortcut['url'] }}" class="group flex items-center gap-3 px-4 py-3 transition-colors hover:bg-well">
                                    <span class="grid size-8 flex-none place-items-center rounded-md bg-accent-soft text-accent"><x-ui.icon :name="$shortcut['icon']" :size="16" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-medium">{{ $shortcut['label'] }}</span>
                                        <span class="block text-xs text-ink-faint">{{ $shortcut['detail'] }}</span>
                                    </span>
                                    <x-ui.icon name="chevron-right" :size="16" class="text-ink-faint transition-transform group-hover:translate-x-0.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            {{-- 4. Who holds the accounts --}}
            <section aria-labelledby="by-role">
                <h2 id="by-role" class="px-1 font-display text-xl">Accounts by role</h2>
                <ul class="mt-4 grid gap-5 px-1">
                    @foreach ($byRole as $row)
                        <li>
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-sm font-medium">{{ $row['role'] }}</span>
                                <span class="text-sm">
                                    <span class="num font-medium">{{ $row['total'] }}</span>
                                    <span class="num ml-1 text-xs text-ink-faint">{{ $percent($row['total']) }}%</span>
                                </span>
                            </div>
                            <div class="mt-2 flex h-1.5 gap-px overflow-hidden rounded-full bg-well" aria-hidden="true">
                                @foreach ($row['counts'] as $status => $value)
                                    @if ($value)
                                        <span class="{{ $statuses[$status]['bar'] }} block h-full min-w-1" style="width: {{ round($value / max(1, $row['total']) * 100, 1) }}%"></span>
                                    @endif
                                @endforeach
                            </div>
                            <p class="mt-1.5 text-xs text-ink-faint">
                                @foreach ($row['counts'] as $status => $value)
                                    <span @class(['num', 'font-medium text-warn' => $value && $status === User::STATUS_PENDING])>{{ $value }}</span> {{ strtolower($statuses[$status]['label']) }}@if (! $loop->last) · @endif
                                @endforeach
                            </p>
                        </li>
                    @endforeach
                    <li class="flex items-baseline justify-between gap-3 border-t border-hairline-strong pt-3">
                        <span class="text-sm font-medium">All roles</span>
                        <span class="num text-sm font-semibold">{{ $accountCount }}</span>
                    </li>
                </ul>
                <p class="mt-3 px-1 text-xs text-ink-faint">Each bar shows that role's accounts by status. The percentage is the role's share of all accounts.</p>
            </section>
        </aside>

        {{-- 5. The decision log --}}
        <section class="min-w-0 lg:col-span-8 lg:row-start-2" aria-labelledby="decisions-title">
            <div class="flex flex-col gap-1 px-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-3">
                <h2 id="decisions-title" class="font-display text-xl">Recent decisions</h2>
                <p class="text-xs text-ink-faint">Approvals and rejections, newest first</p>
            </div>
            @if ($decisions->isEmpty())
                <p class="mt-3 rounded-lg border border-dashed border-hairline-strong px-5 py-6 text-sm text-ink-soft">Account approvals and rejections appear here once they are made.</p>
            @else
                <ol class="mt-3 border-t border-hairline">
                    @foreach ($decisions as $account)
                        <li class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 border-b border-hairline px-1 py-3">
                            <x-ui.avatar :user="$account" size="sm" />
                            <p class="min-w-0 text-sm">
                                <span class="font-medium">{{ $account->full_name }}</span>
                                <span class="text-ink-faint">· {{ $account->role }}@if ($account->verifier) · by {{ $account->verifier->full_name }}@endif</span>
                            </p>
                            <span class="flex items-center gap-3">
                                <x-ui.badge :status="$account->account_status">{{ $account->account_status === User::STATUS_REJECTED ? 'Not approved' : $account->account_status }}</x-ui.badge>
                                <time datetime="{{ $account->verified_at->toIso8601String() }}" class="num w-20 text-right text-xs text-ink-faint max-sm:hidden">{{ $account->verified_at->diffForHumans() }}</time>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    @foreach ($sections as $section)
        <div class="mt-6 lg:mt-8">@include($section['view'], $section['data'])</div>
    @endforeach
</x-layouts.workspace>
