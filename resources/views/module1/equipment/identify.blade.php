@php($removed = $item->trashed())

<x-layouts.workspace :title="$item->equipment_name" :current="$canManage ? 'qr-lookup' : null">
    <x-ui.page-header :title="$item->equipment_name" :description="$removed ? 'This item was removed from the register.' : 'Identified from its QR label.'">
        @if ($canManage && ! $removed)
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('m1.equipment.show', $item)">Open in the register</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($removed)
        <x-ui.notice tone="bad" icon="alert" class="mb-4 lg:mb-6">
            This label belongs to an item that is no longer in the register. Do not lend or use it; return it to Lab Technical Staff.
        </x-ui.notice>
    @endif

    <x-ui.card class="max-w-3xl" title="Equipment">
        <x-slot:actions>
            @unless ($removed)
                <x-ui.badge :status="$item->equipment_availability_status" />
            @endunless
        </x-slot:actions>

        <x-ui.asset-tag size="lg" label="QR reference">{{ $item->equipment_QrCode }}</x-ui.asset-tag>
        <dl class="detail-list mt-5">
            <div class="detail-row"><dt>Specifications</dt><dd class="whitespace-pre-line">{{ $item->equipment_specifications }}</dd></div>
            <div class="detail-row"><dt>Owner</dt><dd>{{ $item->equipment_owner }}</dd></div>
            <div class="detail-row"><dt>Location</dt><dd>{{ $item->venue?->venue_name }}{{ $item->venue?->venue_location ? ' · '.$item->venue->venue_location : '' }}</dd></div>
            <div class="detail-row"><dt>Availability</dt><dd>{{ $removed ? 'Removed from the register' : $item->equipment_availability_status }}</dd></div>
        </dl>
    </x-ui.card>
</x-layouts.workspace>
