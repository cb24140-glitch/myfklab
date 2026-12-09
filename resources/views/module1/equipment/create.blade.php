<x-layouts.workspace title="Register equipment" current="equipment" :breadcrumbs="[['label' => 'Equipment', 'url' => route('m1.equipment.index')], ['label' => 'Register', 'url' => null]]">
    <x-ui.page-header title="Register equipment" description="Register every physical unit separately. Each one gets its own QR reference." />

    <div class="max-w-3xl">
        @include('module1.equipment._form')
    </div>
</x-layouts.workspace>
