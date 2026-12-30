{{-- Latest registrations search results. --}}
@if ($rows->isEmpty())
    <p class="mt-3 rounded-lg border border-dashed border-hairline-strong px-5 py-6 text-sm break-words text-ink-soft">No equipment matches “{{ $term }}”. Try an equipment name, equipment ID, QR reference or laboratory.</p>
@else
    <ul class="mt-3 border-t border-hairline">
        @foreach ($rows as $item)
            @include('module1.dashboard.registration-row', ['canOpen' => true])
        @endforeach
    </ul>
    <p class="px-1 pt-3 text-xs text-ink-faint">
        @if ($total > $rows->count())
            Showing the {{ $rows->count() }} newest of {{ $total }} matches. Keep typing to narrow the list.
        @else
            {{ trans_choice('{1} 1 match|[2,*] :count matches', $total) }}
        @endif
    </p>
@endif
