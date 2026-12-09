<x-layouts.workspace :title="'Edit '.$item->equipment_name" current="equipment" :breadcrumbs="[['label' => 'Equipment', 'url' => route('m1.equipment.index')], ['label' => $item->equipment_QrCode, 'url' => route('m1.equipment.show', $item)], ['label' => 'Edit', 'url' => null]]">
    <x-ui.page-header :title="'Edit '.$item->equipment_name" description="The QR reference stays the same, so printed labels keep working." />

    <div class="max-w-3xl">
        @include('module1.equipment._form')
    </div>
</x-layouts.workspace>
