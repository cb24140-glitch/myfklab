<section class="card p-5 md:p-6" aria-label="Penalty operations summary">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold">Penalty management</h2>
            <p class="text-sm text-ink-faint">Active cases, overdue payment deadlines, configured rules, and penalties you issued.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button size="sm" variant="secondary" :href="route('m4.penalties.index')">All penalties</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('m4.admin.rules.index')">Configure rules</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('m4.reports.index')">Reports</x-ui.button>
            <x-ui.button size="sm" icon="plus" :href="route('m4.penalties.create')">Issue penalty</x-ui.button>
        </div>
    </div>

    <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Active penalties</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $activeCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Overdue active</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $overdueCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Issued by you</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $issuedByMeCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Active fines (RM)</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($totalFineActive, 2) }}</dd>
        </div>
    </dl>
</section>