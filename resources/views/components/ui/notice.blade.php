@props(['icon' => 'info', 'tone' => null])

<div {{ $attributes->class(['notice', 'notice-'.$tone => $tone]) }}>
    <x-ui.icon :name="$icon" :size="16" />
    <div>{{ $slot }}</div>
</div>
