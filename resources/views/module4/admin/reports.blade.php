<x-layouts.workspace title="Penalty reports" current="penalty-reports">
    <x-ui.page-header
        :title="$isStudent ? 'My penalty report' : 'Penalty reports'"
        :description="$isStudent ? 'A private summary of your penalty history, points, and fines.' : 'A current operational summary of recorded penalties across MyFKLab.'"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="file-text" :href="route('m4.reports.download')">Download CSV</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <dl class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <dt class="text-xs text-ink-faint">Penalty records</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $summary['count'] }}</dd>
        </div>
        <div class="card p-4">
            <dt class="text-xs text-ink-faint">Active</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $summary['active'] }}</dd>
        </div>
        <div class="card p-4">
            <dt class="text-xs text-ink-faint">Assigned points</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $summary['points'] }}</dd>
        </div>
        <div class="card p-4">
            <dt class="text-xs text-ink-faint">Recorded fines (RM)</dt>
            <dd class="mt-1 text-xl font-semibold tabular-nums">{{ number_format((float) $summary['fine'], 2) }}</dd>
        </div>
    </dl>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-label="Penalties by status">
            <div class="border-b border-line px-5 py-4 md:px-6">
                <h2 class="text-base font-semibold">Breakdown by status</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Status</th>
                            <th scope="col">Count</th>
                            <th scope="col">Points</th>
                            <th scope="col">Fines (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byStatus as $row)
                            <tr>
                                <td><x-ui.badge :status="$row->penalty_status" /></td>
                                <td class="num">{{ $row->total }}</td>
                                <td class="num">{{ $row->total_points }}</td>
                                <td class="num">{{ number_format((float) $row->total_fine, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-sm text-ink-faint">No penalty records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" aria-label="Penalties by violation rule">
            <div class="border-b border-line px-5 py-4 md:px-6">
                <h2 class="text-base font-semibold">Breakdown by violation rule</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Rule</th>
                            <th scope="col">Issued</th>
                            <th scope="col">Points</th>
                            <th scope="col">Fines (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byRule as $rule)
                            <tr>
                                <td class="font-medium">{{ $rule->violation_type }}</td>
                                <td class="num">{{ $rule->total }}</td>
                                <td class="num">{{ $rule->total_points }}</td>
                                <td class="num">{{ number_format((float) $rule->total_fine, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-sm text-ink-faint">No penalties by rule yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card mt-6" aria-label="Penalty report details">
        <div class="border-b border-line px-5 py-4 md:px-6">
            <h2 class="text-base font-semibold">Penalty details</h2>
            <p class="mt-1 text-sm text-ink-faint">The downloadable CSV contains the full report, including records beyond this page.</p>
        </div>
        @if ($penalties->isEmpty())
            <x-ui.empty-state icon="file-text" :heading-level="3" title="No penalty records to report">
                When penalty records are issued, their status and amounts will appear here.
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            @unless ($isStudent)
                                <th scope="col">Student</th>
                            @endunless
                            <th scope="col">Violation</th>
                            <th scope="col" class="hidden md:table-cell">Booking / borrowing</th>
                            <th scope="col">Points / fine</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penalties as $penalty)
                            <tr>
                                <td data-stack="tag">
                                    <a class="font-medium hover:underline" href="{{ $isStudent ? route('m4.student.penalties.show', $penalty) : route('m4.penalties.show', $penalty) }}">
                                        {{ $penalty->qr_code ?? ('PEN-'.$penalty->penalty_id) }}
                                    </a>
                                </td>
                                @unless ($isStudent)
                                    <td>{{ $penalty->user?->full_name ?? 'Unknown student' }}</td>
                                @endunless
                                <td data-stack="main">{{ $penalty->rule?->violation_type ?? '—' }}</td>
                                <td class="cell-muted hidden md:table-cell">
                                    @if ($penalty->booking_id)
                                        Booking #{{ $penalty->booking_id }}
                                    @elseif ($penalty->request_id)
                                        Borrowing #{{ $penalty->request_id }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="num">{{ $penalty->points_assigned }} pts · RM {{ number_format((float) $penalty->fine_amount, 2) }}</td>
                                <td data-stack="status"><x-ui.badge :status="$penalty->penalty_status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <x-ui.pagination :paginator="$penalties" noun="penalty" />
    </section>
</x-layouts.workspace>
