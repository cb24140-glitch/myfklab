{{-- One equipment unit in Latest registrations, on the staff dashboard and in its search results. --}}
<li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 border-b border-hairline px-1 py-3 sm:grid-cols-[auto_minmax(0,1fr)_auto]">
    <x-ui.asset-tag label="QR reference" class="justify-self-start">{{ $item->equipment_QrCode }}</x-ui.asset-tag>
    <p class="min-w-0 text-sm max-sm:col-span-2 max-sm:row-start-2">
        @if ($canOpen)
            <a href="{{ route('m1.equipment.show', $item) }}" class="font-medium hover:underline">{{ $item->equipment_name }}</a>
        @else
            <span class="font-medium">{{ $item->equipment_name }}</span>
        @endif
        <span class="block truncate text-xs text-ink-faint">{{ $item->venue?->venue_name }}@if ($item->registrar) · registered by {{ $item->registrar->full_name }}@endif</span>
    </p>
    <x-ui.badge :status="$item->equipment_availability_status" class="max-sm:col-start-2 max-sm:row-start-1" />
</li>
