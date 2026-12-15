<x-layouts.public description="Book a lab workstation, borrow equipment and keep your lab day moving at the Faculty of Computing, UMPSA." class="l" x-data="landing">
    <x-slot:head>
        {{-- public.js imports this chunk dynamically; preloading it removes one round trip before the floor plan is rendered. --}}
        <link rel="modulepreload" href="{{ Vite::asset('resources/js/public/landing.js') }}">
    </x-slot:head>
    <a class="l-skip fixed z-[90] top-3 left-3 py-[0.6rem] px-4 rounded-[0.6rem] bg-(--mint) text-(--ink) font-semibold" href="#main">Skip to content</a>

    <div class="l-scrim fixed inset-0 z-[39] bg-[rgb(2_10_14_/_0.6)]" x-show="menuOpen" x-cloak x-transition.opacity @click="closeMenu()" aria-hidden="true"></div>
    <header class="l-top sticky top-0 z-40 pt-[env(safe-area-inset-top,0px)]" id="topbar" :class="{ 'is-menu-open': menuOpen }" @keydown.escape="menuOpen && closeMenu(true)" @keydown.tab="menuOpen && trapMenu($event)">
        <div class="l-top-inner flex items-center gap-8 h-21 my-0 mx-(--gutter)">
            <a href="#top" class="l-brand flex items-center gap-3 text-(--text) no-underline" aria-label="MyFKLab home">
                <svg class="l-mark" width="34" height="34" viewBox="0 0 32 32" aria-hidden="true"><rect x=".75" y=".75" width="30.5" height="30.5" rx="9" /><path d="M9.5 21.5v-11l6.5 6.5 6.5-6.5v11" /></svg>
                <span class="l-word text-[1.5rem] font-[680] tracking-[-0.045em]">MyFKLab<span>.</span></span>
                <span class="l-unit hidden ml-2 pl-[1.1rem] text-(--soft) text-[0.75rem] font-semibold tracking-[0.12em] leading-[1.35] uppercase min-[70rem]:block" aria-hidden="true"><span>Faculty of Computing</span><span>UMPSA</span></span>
                <img src="{{ asset('images/umpsa-logo.webp') }}" alt="" class="l-umpsa-logo" width="28" height="41" decoding="async">
            </a>
            <nav class="l-nav hidden gap-9 ml-auto min-[60rem]:flex" aria-label="Main">
                <a href="#experience" :aria-current="section === 'experience' ? 'true' : null">The experience</a>
                <a href="#features" :aria-current="section === 'features' ? 'true' : null">What you can do</a>
                <a href="#how" :aria-current="section === 'how' ? 'true' : null">How it works</a>
            </nav>
            <div class="l-top-actions flex items-center gap-6 ml-auto min-[60rem]:ml-10">
                @auth
                    <a href="{{ route('home') }}" class="l-pill items-center gap-[0.35rem] min-h-11 py-0 px-[1.2rem] rounded-[99px] bg-[rgb(143_211_193_/_0.08)] text-(--text) text-[0.9375rem] font-semibold no-underline">Open MyFKLab <x-ui.icon name="arrow-up-right" size="16" /></a>
                @else
                    <a href="{{ route('register') }}" class="l-link text-(--text) text-[0.9375rem] font-semibold no-underline max-[30rem]:hidden">Create account</a>
                    <a href="{{ route('login') }}" class="l-pill items-center gap-[0.35rem] min-h-11 py-0 px-[1.2rem] rounded-[99px] bg-[rgb(143_211_193_/_0.08)] text-(--text) text-[0.9375rem] font-semibold no-underline">Sign in <x-ui.icon name="arrow-up-right" size="16" /></a>
                @endauth
                <button type="button" class="l-menu-btn place-items-center w-11 h-11 flex-none -ml-3 rounded-[99px] text-(--text) max-[30rem]:ml-0" x-ref="menuBtn" @click="menuOpen ? closeMenu() : openMenu()" :aria-expanded="menuOpen.toString()" aria-controls="l-menu">
                    <span class="sr-only" x-text="menuOpen ? 'Close menu' : 'Menu'">Menu</span>
                    <span class="l-menu-icon grid gap-[0.35rem] w-5" aria-hidden="true"><i></i><i></i></span>
                </button>
            </div>
        </div>
        <div class="l-menu" id="l-menu" x-show="menuOpen" x-cloak x-transition:enter="l-menu-enter" x-transition:enter-start="l-menu-from" x-transition:leave="l-menu-leave" x-transition:leave-end="l-menu-from">
            <nav class="l-menu-nav grid" aria-label="Sections">
                <a href="#experience" @click="closeMenu()" :aria-current="section === 'experience' ? 'true' : null"><span class="l-menu-n text-(--faint) text-[0.8125rem] font-[family-name:var(--font-mono)]">01</span>The experience</a>
                <a href="#features" @click="closeMenu()" :aria-current="section === 'features' ? 'true' : null"><span class="l-menu-n text-(--faint) text-[0.8125rem] font-[family-name:var(--font-mono)]">02</span>What you can do</a>
                <a href="#how" @click="closeMenu()" :aria-current="section === 'how' ? 'true' : null"><span class="l-menu-n text-(--faint) text-[0.8125rem] font-[family-name:var(--font-mono)]">03</span>How it works</a>
            </nav>
            <div class="l-menu-foot flex flex-wrap items-center justify-between gap-y-3 gap-x-6">
                @auth
                    <a href="{{ route('home') }}" class="l-pill items-center gap-[0.35rem] min-h-11 py-0 px-[1.2rem] rounded-[99px] bg-[rgb(143_211_193_/_0.08)] text-(--text) text-[0.9375rem] font-semibold no-underline l-menu-pill">Open MyFKLab <x-ui.icon name="arrow-up-right" size="16" /></a>
                @else
                    <a href="{{ route('register') }}" class="l-menu-signin inline-flex items-center min-h-11 text-(--text) text-[1rem] font-semibold no-underline">Create account</a>
                    <a href="{{ route('login') }}" class="l-pill items-center gap-[0.35rem] min-h-11 py-0 px-[1.2rem] rounded-[99px] bg-[rgb(143_211_193_/_0.08)] text-(--text) text-[0.9375rem] font-semibold no-underline l-menu-pill">Sign in <x-ui.icon name="arrow-up-right" size="16" /></a>
                @endauth
            </div>
            <p class="l-menu-note text-(--faint) text-[0.8125rem]">Faculty of Computing · UMPSA</p>
        </div>
    </header>

    <main id="main">
        <section class="l-hero grid gap-12 items-center min-h-[calc(100dvh_-_5.25rem)] pt-[clamp(2rem,6vh,4rem)] pb-[clamp(3rem,8vh,5rem)] px-(--gutter) lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:gap-8" id="top" aria-labelledby="hero-title">
            <div class="l-hero-copy">
                <p class="l-hero-place flex items-center gap-4 mb-9 text-(--soft) text-[0.8125rem] font-[650] tracking-[0.14em] uppercase"><span aria-hidden="true"></span>Faculty of Computing · Pekan</p>
                <h1 id="hero-title" class="l-display grid font-[460] tracking-[-0.02em] leading-none text-[#b9c9ce] text-[length:clamp(3rem,5.4vw,6.25rem)] font-[family-name:var(--font-display)]">
                    <span class="l-hero-mask block overflow-hidden pb-[0.08em]"><span class="l-hero-line block">Your next idea</span></span>
                    <span class="l-hero-mask block overflow-hidden pb-[0.08em]"><span class="l-hero-line block l-accent text-(--mint) italic">needs a space.</span></span>
                </h1>
                <span class="l-hero-rule block w-26 h-[4px] mt-4 rounded-[99px]" aria-hidden="true"></span>
                <p class="l-hero-lead max-w-[30rem] mt-8 text-(--soft) leading-[1.55] text-[length:clamp(1.0625rem,1.5vw,1.25rem)]">Find a workstation, borrow the equipment you need, and keep your lab day moving, all in one place.</p>
                <div class="l-hero-actions flex flex-wrap gap-[0.85rem] mt-10">
                    <a href="#experience" class="l-btn inline-flex items-center justify-center gap-[0.6rem] min-h-14 py-0 px-[1.6rem] rounded-[99px] text-[1rem] font-[650] no-underline l-btn-primary bg-(--mint) text-(--ink)">Explore the experience <x-ui.icon name="arrow-up-right" /></a>
                    @auth
                        <a href="{{ route('home') }}" class="l-btn inline-flex items-center justify-center gap-[0.6rem] min-h-14 py-0 px-[1.6rem] rounded-[99px] text-[1rem] font-[650] no-underline l-btn-ghost text-(--text)"><x-ui.icon name="arrow-up-right" size="16" />Open MyFKLab</a>
                    @else
                        <a href="{{ route('login') }}" class="l-btn inline-flex items-center justify-center gap-[0.6rem] min-h-14 py-0 px-[1.6rem] rounded-[99px] text-[1rem] font-[650] no-underline l-btn-ghost text-(--text)"><x-ui.icon name="arrow-up-right" size="16" />Sign in</a>
                    @endauth
                </div>
            </div>

            <div class="l-showcase relative pt-14" id="experience" aria-label="MyFKLab workstation booking">
                <div class="l-window-back absolute top-0 left-[-4%] right-[12%] h-44 py-4 px-5 rounded-[1rem] bg-[rgb(20_56_68_/_0.75)]" aria-hidden="true">
                    <span class="l-back-title inline-flex items-center gap-[0.6rem] text-(--soft) text-[0.8125rem] font-semibold"><i></i>MyFKLab / Lab spaces</span>
                    <span class="l-back-date text-(--faint) text-[0.75rem] font-[650] num" x-text="dayLabel"></span>
                    <span class="l-back-rows flex gap-2 mt-6 opacity-[0.4]"><i></i><i></i><i></i><i></i></span>
                </div>
                <div class="l-window relative grid grid-cols-[3.5rem_minmax(0,1fr)] overflow-hidden rounded-[1.25rem] bg-[#fff] text-(--ink) lg:ml-[6%]">
                    <div class="l-win-rail flex flex-col items-center gap-[1.1rem] py-4 px-0 bg-[#0f2a33]" aria-hidden="true">
                        <svg class="l-mark" width="30" height="30" viewBox="0 0 32 32"><rect x=".75" y=".75" width="30.5" height="30.5" rx="9" /><path d="M9.5 21.5v-11l6.5 6.5 6.5-6.5v11" /></svg>
                        <span class="l-win-icon grid place-items-center w-9 h-9 rounded-[0.6rem] text-[#8fa7b0] is-active"><x-ui.icon name="layout-grid" /></span>
                        <span class="l-win-icon grid place-items-center w-9 h-9 rounded-[0.6rem] text-[#8fa7b0]"><x-ui.icon name="monitor" /></span>
                        <span class="l-win-initials mt-auto text-[#8fa7b0] text-[0.75rem] font-bold">FK</span>
                    </div>
                    <div class="l-win-main min-w-0">
                        <div class="l-win-head flex flex-wrap items-center justify-between gap-3 py-4 px-[1.1rem]">
                            <div>
                                <p class="l-win-kicker text-[#627b85] text-[0.6875rem] font-[650] tracking-[0.06em] uppercase">My workspace</p>
                                <p class="l-win-title text-[1.15rem] font-[620] tracking-[-0.01em]">Lab spaces</p>
                            </div>
                            <div class="l-win-controls flex flex-wrap gap-[0.4rem]">
                                <label><span class="sr-only">Lab</span>
                                    <select class="l-sel-lab" x-model="labId"><template x-for="lab in labs" :key="lab.id"><option :value="lab.id" x-text="lab.name"></option></template></select>
                                </label>
                                <label><span class="sr-only">Day</span>
                                    <select class="l-sel-day" x-model="day"><template x-for="day in days" :key="day"><option :value="day" x-text="formatShortDay(day)"></option></template></select>
                                </label>
                                <label><span class="sr-only">Time</span>
                                    <select class="l-sel-time" x-model="slot"><template x-for="slot in slots" :key="slot.id"><option :value="slot.id" x-text="slotLabel(slot)"></option></template></select>
                                </label>
                            </div>
                        </div>
                        <div class="l-win-sub flex items-center justify-between gap-4 py-[0.85rem] px-[1.1rem] bg-[#f7f9f8]">
                            <div>
                                <p class="l-win-h text-[0.875rem] font-[680]">Choose a workstation</p>
                                <p class="l-win-p text-[#6f8790] text-[0.75rem]">Find a free desk on the floor plan</p>
                            </div>
                            <p class="l-win-free inline-flex items-center gap-[0.4rem] text-[#1a7a72] text-[0.75rem] font-[650] num"><span></span><span x-text="freeCount + ' of 12 free'"></span></p>
                        </div>
                        <div class="l-plan relative my-[0.85rem] mx-[1.1rem] py-[2.6rem] pr-18 pl-[1.6rem] rounded-[0.75rem] bg-[#f1f4f3]" x-ref="plan">
                            <span class="l-plan-wall-label absolute top-[0.45rem] left-[50%] text-[#5d737c] text-[0.5625rem] font-bold tracking-[0.1em] uppercase">Teaching wall</span>
                            <span class="l-plan-board absolute top-[1.35rem] left-[32%] right-[38%] h-3 rounded-[2px] bg-[#e6ecea]" aria-hidden="true"></span>
                            <span class="l-plan-storage absolute top-[30%] right-[0.9rem] grid w-[2.6rem] h-24 pb-[0.3rem] rounded-[0.3rem] bg-[#e6ecea] text-[#6f8790] text-[0.5rem] font-bold" aria-hidden="true">Storage</span>
                            <span class="l-plan-entry absolute right-4 bottom-[0.4rem] text-[#5d737c] text-[0.5625rem] font-bold tracking-[0.1em] uppercase" aria-hidden="true">Entry</span>
                            <div class="l-desks grid grid-cols-[repeat(4,1fr)] grid-rows-[repeat(3,4.9rem)] gap-y-6 gap-x-5" role="group" aria-label="Workstations">
                                <template x-for="desk in desks" :key="desk.id">
                                    <button type="button" class="l-desk relative grid justify-items-center gap-[0.2rem] pt-4" :data-desk="desk.id" :data-state="desk.state" :class="{ 'is-selected': selected === desk.id }" :disabled="desk.state !== 'free'" :aria-pressed="(selected === desk.id).toString()" :aria-label="'Workstation ' + desk.id + (desk.state === 'free' ? ', available' : ', reserved')" @click="pick(desk)">
                                        <span class="l-desk-id absolute top-0 left-0 text-[#2b3f47] text-[0.625rem] font-bold" x-text="desk.id"></span>
                                        <span class="l-desk-top grid place-items-center w-full h-10 rounded-[0.35rem] bg-[#d9efe7] text-[#4e7f76]"><x-ui.icon name="monitor" /></span>
                                        <span class="l-desk-chair w-[1.2rem] h-[1.2rem] rounded-[99px] bg-[#b9cdd0]" aria-hidden="true"></span>
                                    </button>
                                </template>
                            </div>
                            <span class="l-cursor absolute top-0 left-0 z-[2] opacity-[0] pointer-events-none" x-ref="cursor" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M4 3l7 17 2.5-7.5L21 10z" /></svg></span>
                        </div>
                        <div class="l-win-foot flex flex-wrap items-center gap-y-[0.4rem] gap-x-4 py-[0.7rem] px-[1.1rem] text-[#4e6670] text-[0.75rem] font-semibold">
                            <span><i class="k-a bg-[#d9efe7]"></i>Available</span>
                            <span><i class="k-r"></i>Reserved</span>
                            <span><i class="k-s bg-[#0f2a33]"></i>Selected</span>
                            <span class="l-win-pick ml-auto text-[#1a7a72] num" x-show="selected" x-cloak x-text="selected ? selected + ' · ' + slotText : ''"></span>
                        </div>
                    </div>
                </div>
                <div class="l-demo-controls flex items-center gap-5 mt-4 py-0 px-1 text-(--soft) text-[0.8125rem] lg:ml-[6%]">
                    <span class="l-demo-caption inline-flex items-center gap-2 flex-1 min-w-0" x-text="selected ? 'Workstation ' + selected + ' held for you' : lab.name + ', ' + dayLabel"></span>
                    <button type="button" @click="replay()"><span class="l-rot grid"><x-ui.icon name="arrow-left" size="14" /></span>Replay</button>
                    <button type="button" @click="toggle()" :aria-pressed="(!playing).toString()"><span x-text="playing ? 'Pause' : 'Play'">Play</span></button>
                </div>
            </div>
        </section>

        <section class="l-section pt-[clamp(5rem,12vh,8rem)] pb-0 px-(--gutter)" id="features" aria-labelledby="feat-title">
            <h2 id="feat-title" class="l-h2 font-[460] tracking-[-0.02em] leading-none text-[length:clamp(2.25rem,4.6vw,4rem)] font-[family-name:var(--font-display)]" data-reveal>What you can do</h2>
            <div class="l-roles grid gap-10 mt-12 min-[56rem]:grid-cols-[repeat(3,1fr)] min-[56rem]:gap-12">
                <article class="l-role pt-6" data-reveal>
                    <h3>Students</h3>
                    <ul>
                        <li>Reserve a workstation in any open lab, two hours at a time</li>
                        <li>Get verified once to borrow equipment</li>
                        <li>Keep every booking and its check-in reference in one place</li>
                    </ul>
                </article>
                <article class="l-role pt-6" data-reveal>
                    <h3>Lab Technical Staff</h3>
                    <ul>
                        <li>Register equipment with its own QR label</li>
                        <li>Look up any item by scanning its code</li>
                        <li>Review borrowing documents from one queue</li>
                    </ul>
                </article>
                <article class="l-role pt-6" data-reveal>
                    <h3>System Administrators</h3>
                    <ul>
                        <li>Approve new student accounts</li>
                        <li>Keep user records current</li>
                        <li>See who reviewed what, and when</li>
                    </ul>
                </article>
            </div>
        </section>

        <section class="l-section pt-[clamp(5rem,12vh,8rem)] pb-0 px-(--gutter)" id="how" aria-labelledby="how-title">
            <h2 id="how-title" class="l-h2 font-[460] tracking-[-0.02em] leading-none text-[length:clamp(2.25rem,4.6vw,4rem)] font-[family-name:var(--font-display)]" data-reveal>How it works</h2>
            <ol class="l-steps grid gap-8 mt-12 min-[56rem]:grid-cols-[repeat(4,1fr)]">
                <li data-reveal><span class="l-step-n block mb-4 text-(--mint) text-[3.5rem] italic font-[460] tracking-[-0.02em] leading-none font-[family-name:var(--font-display)] num">1</span><h3>Sign in</h3><p>Use your University ID. New students register once and are approved by the faculty.</p></li>
                <li data-reveal><span class="l-step-n block mb-4 text-(--mint) text-[3.5rem] italic font-[460] tracking-[-0.02em] leading-none font-[family-name:var(--font-display)] num">2</span><h3>Pick a lab and a time</h3><p>Compare labs by what they have and how full they are, then choose a two-hour block.</p></li>
                <li data-reveal><span class="l-step-n block mb-4 text-(--mint) text-[3.5rem] italic font-[460] tracking-[-0.02em] leading-none font-[family-name:var(--font-display)] num">3</span><h3>Choose your workstation</h3><p>Pick a free desk on the room’s floor plan, by the window or near the front.</p></li>
                <li data-reveal><span class="l-step-n block mb-4 text-(--mint) text-[3.5rem] italic font-[460] tracking-[-0.02em] leading-none font-[family-name:var(--font-display)] num">4</span><h3>Walk in and check in</h3><p>Show your booking reference at the lab door and start working.</p></li>
            </ol>
            <div class="l-close flex flex-wrap items-center justify-between gap-6 mt-[clamp(4rem,10vh,7rem)] p-[clamp(2rem,5vw,3.5rem)] rounded-[1.5rem]" data-reveal>
                <p class="l-close-title font-[460] tracking-[-0.02em] text-[length:clamp(2rem,4vw,3.25rem)] font-[family-name:var(--font-display)]">Your seat is waiting.</p>
                @auth
                    <a href="{{ route('home') }}" class="l-btn inline-flex items-center justify-center gap-[0.6rem] min-h-14 py-0 px-[1.6rem] rounded-[99px] text-[1rem] font-[650] no-underline l-btn-primary bg-(--mint) text-(--ink)">Open MyFKLab <x-ui.icon name="arrow-up-right" /></a>
                @else
                    <a href="{{ route('register') }}" class="l-btn inline-flex items-center justify-center gap-[0.6rem] min-h-14 py-0 px-[1.6rem] rounded-[99px] text-[1rem] font-[650] no-underline l-btn-primary bg-(--mint) text-(--ink)">Create your account <x-ui.icon name="arrow-up-right" /></a>
                @endauth
            </div>
        </section>
    </main>

    <footer class="l-footer flex flex-wrap justify-between gap-3 mt-[clamp(4rem,10vh,6rem)] mb-0 mx-(--gutter) pt-6 pb-[calc(2rem_+_env(safe-area-inset-bottom,0px))] px-0 text-(--faint) text-[0.875rem]">
        <span>MyFKLab · Faculty of Computing, Universiti Malaysia Pahang Al-Sultan Abdullah</span>
    </footer>
</x-layouts.public>
