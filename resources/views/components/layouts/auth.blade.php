@props(['title', 'lead' => null, 'wide' => false, 'centered' => false])

<x-layouts.public :title="$title" class="auth">
    <a class="auth-skip fixed z-50 top-3 left-3 py-[0.6rem] px-4 rounded-[0.6rem] bg-(--mint) text-(--ink) font-semibold" href="#auth-main">Skip to main content</a>
    <x-ui.toasts />

    @if ($centered)
        <div class="auth-solo relative min-h-dvh">
            <header class="auth-solo-bar absolute top-0 right-0 bottom-auto left-0 pt-[calc(1.25rem_+_env(safe-area-inset-top,0px))] pb-0 px-(--gutter) lg:pt-9 lg:pb-0 lg:px-[clamp(2.5rem,5vw,4.5rem)]">
                <x-auth.brand />
            </header>

            <main id="auth-main" class="auth-solo-main grid place-items-center min-h-dvh" tabindex="-1">
                <div @class(['auth-solo-body w-full', 'auth-solo-body-wide' => $wide])>
                    {{ $before ?? '' }}
                    <h1 class="auth-title font-[460] tracking-[-0.02em] leading-[1.02] font-[family-name:var(--font-display)] text-[length:clamp(2.375rem,6vw,4.25rem)] lg:max-w-[14ch]">{{ $heading }}</h1>
                    @if ($lead)
                        <p class="auth-lead max-w-[30rem] mt-4 text-(--soft) text-[1.0625rem] leading-[1.55] lg:mt-6 lg:text-[1.125rem]">{{ $lead }}</p>
                    @endif
                    {{ $slot }}
                </div>
            </main>

            @isset($footer)
                <footer class="auth-solo-foot absolute top-auto right-0 bottom-0 left-0 pt-0 pb-[calc(1.5rem_+_env(safe-area-inset-bottom,0px))] px-(--gutter) text-(--faint) text-[0.8125rem] text-center">{{ $footer }}</footer>
            @endisset
        </div>
    @else
        <div class="auth-shell grid grid-rows-[auto_1fr] min-h-dvh lg:grid-cols-[minmax(0,1fr)_minmax(30rem,0.92fr)] lg:grid-rows-none">
            <header class="auth-panel flex flex-col pt-[calc(1.25rem_+_env(safe-area-inset-top,0px))] pb-0 px-(--gutter) lg:sticky lg:top-0 lg:h-dvh lg:py-9 lg:px-[clamp(2.5rem,5vw,4.5rem)] lg:overflow-hidden">
                <x-auth.brand />

                <div class="auth-intro mt-[clamp(2rem,8vw,3rem)] lg:mt-[clamp(3rem,12vh,7.5rem)]" data-auth-intro>
                    <h1 class="auth-title font-[460] tracking-[-0.02em] leading-[1.02] font-[family-name:var(--font-display)] text-[length:clamp(2.375rem,6vw,4.25rem)] lg:max-w-[14ch]">{{ $heading }}</h1>
                    @if ($lead)
                        <p class="auth-lead max-w-[30rem] mt-4 text-(--soft) text-[1.0625rem] leading-[1.55] lg:mt-6 lg:text-[1.125rem]">{{ $lead }}</p>
                    @endif
                </div>

                <x-auth.plan />

                <p class="auth-unit hidden lg:block lg:mt-6 lg:text-(--faint) lg:text-[0.8125rem]">Faculty of Computing · Universiti Malaysia Pahang Al-Sultan Abdullah</p>
            </header>

            <main id="auth-main" class="auth-main flex flex-col pt-8 pb-[calc(2rem_+_env(safe-area-inset-bottom,0px))] px-(--gutter) lg:justify-center lg:py-12 lg:px-[clamp(2.5rem,6vw,6rem)]" tabindex="-1">
                <div @class(['auth-content w-full', 'auth-content-wide' => $wide])>
                    {{ $slot }}
                </div>
                <p class="auth-foot mt-auto pt-12 text-(--faint) text-[0.8125rem] lg:hidden">Faculty of Computing · UMPSA</p>
            </main>
        </div>
    @endif
</x-layouts.public>
