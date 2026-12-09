@use('App\Services\Module1\EquipmentAvailability')

@php($onLoan = $item->equipment_availability_status === EquipmentAvailability::ON_LOAN)

<x-layouts.workspace :title="$item->equipment_name" current="equipment" :breadcrumbs="[['label' => 'Equipment', 'url' => route('m1.equipment.index')], ['label' => $item->equipment_QrCode, 'url' => null]]">
    <x-ui.page-header :title="$item->equipment_name" :description="$item->venue?->venue_name">
        <x-slot:actions>
            @unless ($onLoan)
                <x-ui.button variant="secondary" :href="route('m1.equipment.edit', $item)">Edit</x-ui.button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
        <x-ui.card class="lg:col-span-3" title="Details">
            <dl class="detail-list">
                <div class="detail-row"><dt>Availability</dt><dd><x-ui.badge :status="$item->equipment_availability_status" /></dd></div>
                <div class="detail-row"><dt>Specifications</dt><dd class="whitespace-pre-line">{{ $item->equipment_specifications }}</dd></div>
                <div class="detail-row"><dt>Owner</dt><dd>{{ $item->equipment_owner }}</dd></div>
                <div class="detail-row"><dt>Lab</dt><dd>{{ $item->venue?->venue_name }}{{ $item->venue?->venue_location ? ' · '.$item->venue->venue_location : '' }}</dd></div>
                <div class="detail-row"><dt>Registered by</dt><dd>{{ $item->registrar?->full_name ?? 'Unknown' }}</dd></div>
                <div class="detail-row"><dt>Equipment ID</dt><dd class="num">{{ $item->equipment_id }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card class="lg:col-span-2" title="QR label" description="Scanning the label opens this item's identification page.">
            <div class="flex items-center gap-4">
                <div class="size-28 flex-none overflow-hidden rounded-md bg-white shadow-[0_0_0_1px_var(--color-hairline-strong)] [&>svg]:block [&>svg]:size-full" role="img" aria-label="QR code for {{ $item->equipment_QrCode }}">
                    {!! $qrSvg !!}
                </div>
                <div class="grid min-w-0 justify-items-start gap-3">
                    <x-ui.asset-tag size="lg" label="QR reference">{{ $item->equipment_QrCode }}</x-ui.asset-tag>
                    <x-ui.button variant="secondary" size="sm" icon="printer" :href="route('m1.equipment.label', $item)">Print label</x-ui.button>
                </div>
            </div>
            @if ($urlProblem)
                <x-ui.notice icon="alert" class="mt-4">{{ $urlProblem }}</x-ui.notice>
            @endif
            <p class="mt-4 text-xs text-ink-faint">Label address</p>
            <p class="mt-1 break-all text-sm" translate="no"><a href="{{ $identifyUrl }}" class="link">{{ $identifyUrl }}</a></p>

            @if ($onLoan)
                <x-ui.notice class="mt-6">This item is on loan, so it cannot be edited or removed until it is returned.</x-ui.notice>
            @else
                <form method="POST" action="{{ route('m1.equipment.destroy', $item) }}" class="mt-6 border-t border-hairline pt-4"
                    data-confirm="Remove this item from the register?"
                    data-confirm-detail="{{ $item->equipment_name }} ({{ $item->equipment_QrCode }}) leaves the register. Scanning its QR label will show that it was removed."
                    data-confirm-action="Remove item">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="ghost" size="sm" class="text-bad">Remove from register</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-layouts.workspace>
