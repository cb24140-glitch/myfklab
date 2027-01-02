<section class="card p-5 md:p-6" aria-label="System penalty overview">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold">Penalty &amp; rule overview</h2>
            <p class="text-sm text-ink-faint">System-wide penalty breakdown and configured rule count.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button size="sm" variant="secondary" :href="route('m4.penalties.index')">All penalties</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('m4.admin.rules.index')">Penalty rules</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('m4.reports.index')">Reports</x-ui.button>
            <x-ui.button size="sm" icon="plus" :href="route('m4.penalties.create')">Issue penalty</x-ui.button>
        </div>
    </div>

    <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Active</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $activeCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Cleared</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $clearedCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Waived</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $waivedCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Penalty rules</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $rulesCount }}</dd>
        </div>
        <div class="rounded-lg border border-line p-3.5">
            <dt class="text-xs text-ink-faint">Total fines (RM)</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($totalFineAll, 2) }}</dd>
        </div>
    </dl>
</section>