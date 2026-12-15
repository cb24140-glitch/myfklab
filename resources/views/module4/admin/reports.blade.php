<x-layouts.workspace title="Penalty reports" current="penalty-reports">
    <x-ui.page-header title="Penalty reports" description="Aggregated penalty totals grouped by status and violation rule." />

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
                            <tr>
                                <td colspan="4" class="text-center text-sm text-ink-faint">No penalty records yet.</td>
                            </tr>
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
                                <td class="num">{{ $rule->penalties_count }}</td>
                                <td class="num">{{ (int) ($rule->penalties_sum_points_assigned ?? 0) }}</td>
                                <td class="num">{{ number_format((float) ($rule->penalties_sum_fine_amount ?? 0), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-sm text-ink-faint">No penalty rules configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.workspace>