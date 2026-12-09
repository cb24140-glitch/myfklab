@props(['icon' => 'inbox', 'title', 'headingLevel' => 3])

<div {{ $attributes->class('empty-state') }}>
    <div class="empty-state-icon"><x-ui.icon :name="$icon" :size="20" /></div>
    <h{{ $headingLevel }} class="empty-state-title">{{ $title }}</h{{ $headingLevel }}>
    @if ($slot->isNotEmpty())
        <p class="empty-state-text">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="empty-state-action">{{ $action }}</div>
    @endisset
</div>
