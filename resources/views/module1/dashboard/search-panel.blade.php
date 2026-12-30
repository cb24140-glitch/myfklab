{{-- Collapsible search field of one dashboard section; its state lives in resources/js/module1/live-search.js. --}}
<div id="{{ $id }}-panel" class="grid grid-rows-[0fr] transition-[grid-template-rows] duration-200 ease-out data-open:grid-rows-[1fr] motion-reduce:transition-none" :data-open="open" inert :inert="! open">
    <div class="min-h-0 overflow-hidden">
        <div class="{{ $inset }} pt-3 pb-1">
            <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
            <div class="relative">
                <x-ui.input :name="$id" :id="$id" icon="search" class="pr-20" :placeholder="$placeholder" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="150"
                    x-ref="input" x-model="query" @input="queryChanged()" @keydown.enter.prevent="search()" />
                <div class="absolute inset-y-0 right-0 flex items-center">
                    <span class="grid text-ink-faint" x-show="loading" x-cloak aria-hidden="true"><x-ui.icon name="spinner" :size="16" class="btn-spinner" /></span>
                    <x-ui.icon-button icon="x" :size="16" label="Clear search" x-show="query" x-cloak @click="clear()" />
                </div>
            </div>
            <p class="mt-2 text-sm text-bad" role="alert" x-show="error" x-cloak x-text="error"></p>
            <p class="sr-only" role="status" x-text="loading ? 'Searching…' : announcement"></p>
        </div>
    </div>
</div>
