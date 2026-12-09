<x-layouts.workspace title="Equipment not found" :current="$canLookUp ? 'qr-lookup' : null">
    <x-ui.page-header title="Equipment not found" />

    <section class="card max-w-3xl" aria-label="Lookup result">
        <x-ui.empty-state icon="qr-code" title="No equipment uses this reference" :heading-level="2">
            {{ $reference !== '' ? 'Nothing in the register matches '.$reference.'.' : 'The label could not be read.' }} Check that the label is an equipment label and not a booking or borrowing QR code.
            @if ($canLookUp)
                <x-slot:action>
                    <x-ui.button size="sm" variant="secondary" icon="search" :href="route('m1.qr.lookup')">Look up another reference</x-ui.button>
                </x-slot:action>
            @endif
        </x-ui.empty-state>
    </section>
</x-layouts.workspace>
