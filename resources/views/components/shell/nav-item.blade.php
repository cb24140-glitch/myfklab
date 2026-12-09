@props(['item', 'active' => false])

<a href="{{ $item['url'] }}" class="rail-link" @if ($active) aria-current="page" @endif>
    @if ($active)
        <span class="rail-pill" aria-hidden="true"></span>
    @endif
    <x-ui.icon :name="$item['icon']" :size="18" />
    <span class="rail-label-full">{{ $item['label'] }}</span>
    <span class="rail-label-short" aria-hidden="true">{{ $item['short'] ?? $item['label'] }}</span>
</a>
