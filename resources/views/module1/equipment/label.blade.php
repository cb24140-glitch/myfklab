{{--
    A printable equipment label. On screen it is a preview with print guidance; in print only the label
    remains, at a fixed physical size, black on white whatever the theme, so it scans reliably.
--}}
<x-layouts.workspace
    :title="'Label for '.$item->equipment_QrCode"
    current="equipment"
    :breadcrumbs="[
        ['label' => 'Equipment', 'url' => route('m1.equipment.index')],
        ['label' => $item->equipment_QrCode, 'url' => route('m1.equipment.show', $item)],
        ['label' => 'Label', 'url' => null],
    ]"
>
    <x-ui.page-header class="print:hidden" title="Print label" :description="'For '.$item->equipment_name.'. Stick it on this unit so anyone can scan it with a phone camera.'">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('m1.equipment.show', $item)">Back to item</x-ui.button>
            <x-ui.button type="button" icon="printer" x-data x-on:click="window.print()">Print label</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($urlProblem)
        <x-ui.notice icon="alert" class="mb-4 print:hidden lg:mb-6" role="status">
            <strong class="font-medium">This label will not open MyFKLab when scanned yet.</strong>
            {{ $urlProblem }}
        </x-ui.notice>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] print:block">
        {{-- The label itself: the only thing that prints --}}
        <div class="grid place-items-center rounded-xl bg-well px-4 py-10 sm:py-14 print:block print:bg-transparent print:p-0">
            <article
                class="grid w-full max-w-[26rem] grid-cols-[auto_minmax(0,1fr)] items-center gap-4 rounded-md bg-white p-3 text-[#13212e] shadow-[0_0_0_1px_rgb(19_33_46/0.16)] print:h-[30mm] print:w-[70mm] print:max-w-none print:gap-[2.5mm] print:rounded-none print:p-[1.5mm] print:shadow-[0_0_0_0.2mm_#9aa3ab]"
                aria-label="Equipment label for {{ $item->equipment_name }}"
            >
                <div class="size-36 sm:size-40 print:size-[26mm] [&>svg]:block [&>svg]:size-full" role="img" aria-label="QR code for {{ $item->equipment_QrCode }}">
                    {!! $svg !!}
                </div>
                <div class="min-w-0">
                    <p class="text-[0.6875rem] font-medium text-[#4a5866] print:text-[6pt]">MyFKLab · Faculty of Computing</p>
                    <p class="mt-1 line-clamp-2 text-base leading-snug font-semibold print:mt-[0.5mm] print:text-[8.5pt]">{{ $item->equipment_name }}</p>
                    <p class="mt-2 font-mono text-[0.9375rem] font-medium tracking-[0.02em] print:mt-[1mm] print:text-[8pt]" translate="no">{{ $item->equipment_QrCode }}</p>
                    @if ($item->venue)
                        <p class="mt-1 truncate text-xs text-[#4a5866] print:mt-[0.5mm] print:text-[6pt]">{{ $item->venue->venue_name }}</p>
                    @endif
                </div>
            </article>
        </div>

        <x-ui.card class="print:hidden" title="Before you print">
            <ul class="grid gap-3 text-sm text-ink-soft">
                <li>Print at <strong class="font-medium text-ink">100% scale</strong> (not "fit to page"). The label is 70 × 30 mm.</li>
                <li>Use white label stock and a black print, then scan it once with a phone camera before sticking it on.</li>
                <li>Every unit has its own reference. Do not copy a label onto another unit.</li>
            </ul>
            <p class="mt-5 border-t border-hairline pt-4 text-xs text-ink-faint">Scanning opens</p>
            <p class="mt-1 text-sm break-all" translate="no">{{ $url }}</p>
        </x-ui.card>
    </div>
</x-layouts.workspace>
