<section class="card p-5 md:p-6" aria-label="Penalty summary">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold">Penalty standing</h2>
            <p class="text-sm text-ink-faint">Current penalty points, fines, and active restrictions.</p>
        </div>
        <div class="flex gap-2">
            <x-ui.button size="sm" variant="secondary" :href="route('m4.reports.index')">View report</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('m4.student.penalties.index')">View my penalties</x-ui.button>
        </div>
    </div>

    <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Active penalties</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $activeCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Active points</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $totalPoints }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Outstanding fine (RM)</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($outstandingFine, 2) }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Resolved / waived</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $resolvedCount }}</dd>
        </div>
    </dl>
</section>