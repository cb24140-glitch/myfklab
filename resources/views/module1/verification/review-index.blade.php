@use('App\Services\Module1\LocalTime')
@use('App\Models\BorrowingVerification', 'Verification')

<x-layouts.workspace title="Verification review" current="verifications">
    <x-ui.page-header title="Verification review" description="Check each student's ID card and enrolment slip. Approved students can borrow equipment." />

    <section class="card" aria-label="Verification submissions">
        <div class="flex flex-wrap items-end justify-between gap-3 px-5 pb-4 pt-5 md:px-6">
            <nav aria-label="Filter by status" class="segmented max-w-full overflow-x-auto">
                @foreach (Verification::STATUSES as $status)
                    <a href="{{ route('m1.verifications.index', array_filter(['status' => $status, 'q' => $filters['q']])) }}" class="segmented-option" @if ($filters['status'] === $status) aria-current="page" data-checked @endif>
                        {{ $status === Verification::STATUS_REJECTED ? 'Not approved' : $status }}
                        <span class="segmented-count">{{ $counts[$status] ?? 0 }}</span>
                    </a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('m1.verifications.index') }}" role="search" class="flex w-full gap-2 sm:w-auto">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <label for="verification-search" class="sr-only">Search students</label>
                <div class="min-w-0 flex-1 sm:w-64">
                    <x-ui.input name="q" id="verification-search" type="search" icon="search" :value="$filters['q']" placeholder="Name or University ID" autocomplete="off" spellcheck="false" />
                </div>
                <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            </form>
        </div>

        @if ($unreviewable > 0)
            <p class="border-t border-hairline px-5 py-3 text-xs text-ink-faint md:px-6">
                {{ trans_choice('{1} 1 pending submission is not listed because the account is deleted, not approved or no longer a Student account.|[2,*] :count pending submissions are not listed because the accounts are deleted, not approved or no longer Student accounts.', $unreviewable) }}
                They stay in each student's history.
            </p>
        @endif

        @if ($verifications->isEmpty())
            <x-ui.empty-state icon="clipboard-check" :heading-level="2" :title="$filters['q'] ? 'No submissions match' : ($filters['status'] === Verification::STATUS_PENDING ? 'No verifications waiting' : 'Nothing here yet')">
                {{ $filters['q'] ? 'Try another name or University ID.' : 'Student submissions appear here.' }}
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Student</th>
                            <th scope="col" class="hidden sm:table-cell">University ID</th>
                            <th scope="col">Submitted</th>
                            <th scope="col" class="hidden md:table-cell">Reviewed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($verifications as $row)
                            <tr>
                                <td data-stack="main">
                                    <a href="{{ route('m1.verifications.show', $row) }}" class="font-medium hover:underline">{{ $row->student?->full_name ?? 'Deleted account' }}</a>
                                    <span class="block text-xs text-ink-faint">{{ $row->student?->academic_program ?? 'Programme not given' }}</span>
                                </td>
                                <td class="hidden sm:table-cell">@if ($row->student)<x-ui.asset-tag label="University ID">{{ $row->student->university_id }}</x-ui.asset-tag>@endif</td>
                                <td class="cell-muted whitespace-nowrap" data-stack="meta"><time datetime="{{ $row->submitted_at->toIso8601String() }}">{{ $row->submitted_at->diffForHumans() }}</time></td>
                                <td class="cell-muted hidden md:table-cell">{{ $row->reviewed_at ? LocalTime::format($row->reviewed_at, 'D MMM YYYY').($row->reviewer ? ' by '.$row->reviewer->full_name : '') : 'Not reviewed yet' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-ui.pagination :paginator="$verifications" noun="submission" />
    </section>
</x-layouts.workspace>
