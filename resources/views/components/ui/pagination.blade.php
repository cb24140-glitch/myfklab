@props(['paginator', 'noun' => 'item'])

@if ($paginator->total() > 0)
    <nav {{ $attributes->class('flex flex-wrap items-center justify-between gap-3 border-t border-hairline px-5 py-3 md:px-6') }} aria-label="Pagination">
        <p class="num text-xs text-ink-faint">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }} {{ \Illuminate\Support\Str::plural($noun, $paginator->total()) }}
        </p>
        @if ($paginator->hasPages())
            <div class="flex gap-2">
                <x-ui.button variant="secondary" size="sm" icon="arrow-left" :href="$paginator->previousPageUrl()" :disabled="$paginator->onFirstPage()">Previous</x-ui.button>
                <x-ui.button variant="secondary" size="sm" icon-right="arrow-right" :href="$paginator->nextPageUrl()" :disabled="! $paginator->hasMorePages()">Next</x-ui.button>
            </div>
        @endif
    </nav>
@endif
