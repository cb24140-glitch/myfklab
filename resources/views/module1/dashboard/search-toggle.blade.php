{{-- Search icon beside a section heading; the negative margin keeps the heading's height unchanged. --}}
<x-ui.icon-button icon="search" :size="16" :label="$label" class="-my-3 -mr-3 max-sm:-mr-5 max-sm:-ml-2 max-sm:bg-transparent" x-ref="toggle" @click="toggle()" ::aria-expanded="open" aria-controls="{{ $id }}-panel" />
