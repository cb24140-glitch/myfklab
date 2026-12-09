@use('App\Services\Module1\EquipmentAvailability')

@php
    $filtered = filled($filters['q']) || $filters['status'] || $filters['venue'];
@endphp

<x-layouts.workspace title="Equipment" current="equipment">
    <x-ui.page-header title="Equipment" :description="trans_choice('{0} The equipment register is empty.|{1} 1 physical unit is registered, each with its own QR reference.|[2,*] :count physical units are registered, each with its own QR reference.', $total)">
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="qr-code" :href="route('m1.qr.lookup')" class="max-sm:hidden">Look up a QR code</x-ui.button>
            <x-ui.button icon="plus" :href="route('m1.equipment.create')">Register equipment</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="card" aria-label="Equipment register">
        <form method="GET" action="{{ route('m1.equipment.index') }}" class="grid gap-3 px-5 pb-4 pt-5 sm:grid-cols-2 md:px-6 lg:flex lg:flex-wrap lg:items-end" role="search">
            <x-ui.field label="Search" for="equipment-search" class="lg:w-72">
                <x-ui.input name="q" id="equipment-search" type="search" icon="search" :value="$filters['q']" placeholder="ID, reference, name or specs" autocomplete="off" spellcheck="false" />
            </x-ui.field>
            <x-ui.field label="Availability" for="equipment-status" class="lg:w-48">
                <select name="status" id="equipment-status" class="input">
                    <option value="">All</option>
                    @foreach (EquipmentAvailability::ALL as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field label="Lab" for="equipment-venue" class="lg:w-56">
                <select name="venue" id="equipment-venue" class="input">
                    <option value="">All labs</option>
                    @foreach ($venues as $venue)
                        <option value="{{ $venue->venue_id }}" @selected((int) $filters['venue'] === $venue->venue_id)>{{ $venue->venue_name }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <x-ui.button type="submit" variant="secondary" icon="search">Apply</x-ui.button>
                @if ($filtered)
                    <x-ui.button variant="ghost" :href="route('m1.equipment.index')">Clear</x-ui.button>
                @endif
            </div>
        </form>

        @if ($equipment->isEmpty())
            <x-ui.empty-state icon="package" :heading-level="2" :title="$filtered ? 'No equipment matches' : 'No equipment registered yet'">
                {{ $filtered ? 'Try another ID, name or lab, or clear the filters.' : 'Register each physical unit so it gets its own QR reference.' }}
                @unless ($filtered)
                    <x-slot:action>
                        <x-ui.button size="sm" icon="plus" :href="route('m1.equipment.create')">Register equipment</x-ui.button>
                    </x-slot:action>
                @endunless
            </x-ui.empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th scope="col">QR reference</th>
                            <th scope="col">Item</th>
                            <th scope="col" class="hidden md:table-cell">Lab</th>
                            <th scope="col">Availability</th>
                            <th scope="col" class="hidden xl:table-cell">ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($equipment as $item)
                            <tr>
                                <td data-stack="tag"><x-ui.asset-tag label="QR reference">{{ $item->equipment_QrCode }}</x-ui.asset-tag></td>
                                <td data-stack="main">
                                    <a href="{{ route('m1.equipment.show', $item) }}" class="font-medium hover:underline">{{ $item->equipment_name }}</a>
                                    <span class="block text-xs text-ink-faint md:hidden">{{ $item->venue?->venue_name }}</span>
                                </td>
                                <td class="cell-muted hidden md:table-cell">{{ $item->venue?->venue_name }}</td>
                                <td data-stack="status"><x-ui.badge :status="$item->equipment_availability_status" /></td>
                                <td class="cell-muted num hidden xl:table-cell">{{ $item->equipment_id }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-ui.pagination :paginator="$equipment" noun="unit" />
    </section>
</x-layouts.workspace>
