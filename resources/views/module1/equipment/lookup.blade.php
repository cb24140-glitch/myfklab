<x-layouts.workspace title="QR lookup" current="qr-lookup">
    <x-ui.page-header title="QR lookup" description="Identify an item from the reference printed under its QR label. Scanning a label with a phone camera opens the same page." />

    <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
        <x-ui.card class="lg:col-span-2" title="Look up an item">
            <form method="GET" action="{{ route('m1.qr.lookup') }}" class="grid gap-4" role="search" novalidate>
                <x-ui.field label="QR reference" for="code" hint="For example EQ-7KQ2-M9XD or EQ-0001. Not case-sensitive." :error="$notFound ? 'No equipment is registered with the reference '.$code.'. Check the label and try again.' : null">
                    <x-ui.input name="code" icon="qr-code" :value="$code" autocomplete="off" spellcheck="false" autocapitalize="characters" required :invalid="$notFound" :described-by="$notFound ? 'code-error' : 'code-hint'" autofocus />
                </x-ui.field>
                <x-ui.button type="submit" icon="search">Look up</x-ui.button>
            </form>
        </x-ui.card>

        <section class="card lg:col-span-3" aria-label="How lookup works">
            <x-ui.empty-state icon="qr-code" title="The item opens on its own page" :heading-level="2">
                Its specifications, owner, lab and current availability are shown there, with a link to edit it.
            </x-ui.empty-state>
        </section>
    </div>
</x-layouts.workspace>
