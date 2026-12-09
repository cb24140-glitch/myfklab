{{--
    Flash notifications for one request, shown as toasts by resources/js/shell/toasts.js.
    Controllers flash `status` (success), `info`, `warning` or `error` with a message, a list of
    messages, or ['message' => '…', 'persistent' => true] for one that stays until dismissed.
    Problems that block the user's task are not toasts: they stay on the page (see WORKSPACE.md).
--}}
@php
    $kinds = [
        'error' => ['tone' => 'bad', 'icon' => 'alert', 'timeout' => 8000, 'label' => 'Error'],
        'warning' => ['tone' => 'warn', 'icon' => 'alert', 'timeout' => 7000, 'label' => 'Warning'],
        'info' => ['tone' => 'info', 'icon' => 'info', 'timeout' => 5000, 'label' => null],
        'status' => ['tone' => 'ok', 'icon' => 'check', 'timeout' => 4500, 'label' => null],
    ];

    $toasts = collect($kinds)->flatMap(function (array $kind, string $key) {
        $value = session($key);
        $entries = is_array($value) && ! array_key_exists('message', $value) ? $value : [$value];

        return collect($entries)
            ->map(fn ($entry) => is_array($entry)
                ? ['message' => (string) ($entry['message'] ?? ''), 'persistent' => (bool) ($entry['persistent'] ?? false)]
                : ['message' => (string) $entry, 'persistent' => false])
            ->filter(fn (array $entry) => trim($entry['message']) !== '')
            ->map(fn (array $entry) => $kind + $entry + ['assertive' => $key === 'error']);
    })->unique(fn (array $toast) => $toast['tone'].'|'.$toast['message'])->values();
@endphp

@if ($toasts->isNotEmpty())
    <section class="toasts" aria-label="Messages" data-toasts>
        @foreach (['assertive' => true, 'polite' => false] as $politeness => $assertive)
            <div class="toast-stack" aria-live="{{ $politeness }}" aria-relevant="additions" data-toast-stack>
                @foreach ($toasts->where('assertive', $assertive) as $toast)
                    <div class="toast toast-{{ $toast['tone'] }}" data-toast data-timeout="{{ $toast['persistent'] ? 0 : $toast['timeout'] }}">
                        <x-ui.icon :name="$toast['icon']" :size="18" class="toast-icon" />
                        <p class="toast-message">
                            @if ($toast['label'])<span class="sr-only">{{ $toast['label'] }}: </span>@endif{{ $toast['message'] }}
                        </p>
                        <button type="button" class="toast-close" aria-label="Dismiss notification" data-toast-close>
                            <x-ui.icon name="x" :size="16" />
                        </button>
                    </div>
                @endforeach
            </div>
        @endforeach
    </section>
@endif
