@props(['items' => []])

@php($count = count($items))

<div class="menu" x-data="menu">
    <button
        type="button"
        class="icon-btn menu-trigger"
        x-ref="trigger"
        aria-controls="attention-panel"
        aria-expanded="false"
        :aria-expanded="open.toString()"
        aria-label="{{ trans_choice('{0} Notifications|{1} Notifications, 1 item needs your attention|[2,*] Notifications, :count items need your attention', $count) }}"
        @click="toggle()"
    >
        <x-ui.icon name="bell" />
        @if ($count)
            <span class="menu-dot" aria-hidden="true"></span>
        @endif
    </button>

    <div id="attention-panel" class="menu-panel menu-panel-wide" x-show="open" x-cloak x-transition.origin.top.right.duration.150ms>
        <p class="menu-heading">Needs your attention</p>

        @forelse ($items as $item)
            <a href="{{ $item['url'] }}" class="menu-item" @click="close()">
                <span class="menu-item-icon"><x-ui.icon :name="$item['icon']" :size="16" /></span>
                <span class="grid min-w-0 gap-0.5">
                    <span class="text-sm font-medium">{{ $item['title'] }}</span>
                    @if ($item['detail'])
                        <span class="text-xs text-ink-faint">{{ $item['detail'] }}</span>
                    @endif
                </span>
            </a>
        @empty
            <div class="menu-empty">
                <x-ui.icon name="check" :size="16" />
                <span>Nothing needs your attention right now.</span>
            </div>
        @endforelse
    </div>
</div>
