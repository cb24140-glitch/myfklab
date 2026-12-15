@use('App\Models\Penalty')

<x-layouts.workspace title="My penalties" current="my-penalties">
    <x-ui.page-header title="My penalties" description="Review your active and past penalty records, points, and payment due dates." />

    <section class="card" aria-label="My penalty records">
        <form method="GET" action="{{ route('m4.student.penalties.index') }}" class="flex flex-wrap items-end gap-3 px-5 pb-4 pt-5 md:px-6" role="search">
            <x-ui.field label="Status" for="student-penalty-status" class="w-48">
                <select name="status" id="student-penalty-status" class="input">
                    <option value="">All</option>
                    @foreach (Penalty::STATUSES as $itemStatus)
                        <option value="{{ $itemStatus }}" @selected($status === $itemStatus)>{{ ucfirst($itemStatus) }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary" icon="search">Apply</x-ui.button>
                @if ($status !== '')
                    <x-ui.button variant="ghost" :href="route('m4.student.penalties.index')">Clear</x-ui.button>
                @endif
            </div>
        </form>

        @if ($penalties->isEmpty())
            <x-ui.empty-state icon="shield-check" :heading-level="2" title="No penalties found">
                {{ $status !== '' ? 'No penalties match the selected status filter.' : 'You have a clean record with no penalties.' }}
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Violation</th>
                            <th scope="col" class="hidden md:table-cell">Points</th>
                            <th scope="col" class="hidden md:table-cell">Fine (RM)</th>
                            <th scope="col" class="hidden lg:table-cell">Due date</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penalties as $penalty)
                            <tr>
                                <td data-stack="tag"><x-ui.asset-tag label="Penalty QR">{{ $penalty->qr_code ?? ('PEN-' . $penalty->penalty_id) }}</x-ui.asset-tag></td>
                                <td data-stack="main">
                                    <a href="{{ route('m4.student.penalties.show', $penalty) }}" class="font-medium hover:underline">{{ $penalty->rule?->violation_type ?? 'Penalty #' . $penalty->penalty_id }}</a>
                                </td>
                                <td class="cell-muted num hidden md:table-cell">{{ $penalty->points_assigned }}</td>
                                <td class="cell-muted num hidden md:table-cell">{{ number_format((float) $penalty->fine_amount, 2) }}</td>
                                <td class="cell-muted hidden lg:table-cell">{{ $penalty->payment_due_date?->format('Y-m-d') ?? '—' }}</td>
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
