{{-- Review queue search results. --}}
@if ($rows->isEmpty())
    <x-ui.empty-state icon="search" title="No matching submissions">No student waiting for review has a name or student ID containing “{{ $term }}”.</x-ui.empty-state>
@else
    <ul>
        @foreach ($rows as $verification)
            @include('module1.dashboard.review-row', ['isOldest' => false, 'canReview' => true])
        @endforeach
    </ul>
    <p class="card-foot">
        @if ($total > $rows->count())
            Showing the {{ $rows->count() }} oldest of {{ $total }} matches. Keep typing to narrow the list.
        @else
            {{ trans_choice('{1} 1 match|[2,*] :count matches', $total) }}
        @endif
    </p>
@endif
