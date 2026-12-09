<x-layouts.public description="Book a lab workstation, borrow equipment and keep your lab day moving at the Faculty of Computing, UMPSA." class="l" x-data="landing">
    <x-slot:head>
        {{-- public.js imports this chunk dynamically; preloading it removes one round trip before the floor plan is rendered. --}}
        <link rel="modulepreload" href="{{ Vite::asset('resources/js/public/landing.js') }}">
    </x-slot:head>
    <a class="l-skip" href="#main">Skip to content</a>

    <div class="l-scrim" x-show="menuOpen" x-cloak x-transition.opacity @click="closeMenu()" aria-hidden="true"></div>
    <header class="l-top" id="topbar" :class="{ 'is-menu-open': menuOpen }" @keydown.escape="menuOpen && closeMenu(true)" @keydown.tab="menuOpen && trapMenu($event)">
        <div class="l-top-inner">
            <a href="#top" class="l-brand" aria-label="MyFKLab home">
                <svg class="l-mark" width="34" height="34" viewBox="0 0 32 32" aria-hidden="true"><rect x=".75" y=".75" width="30.5" height="30.5" rx="9" /><path d="M9.5 21.5v-11l6.5 6.5 6.5-6.5v11" /></svg>
                <span class="l-word">MyFKLab<span>.</span></span>
                <span class="l-unit" aria-hidden="true"><span>Faculty of Computing</span><span>UMPSA</span></span>
            </a>
            <nav class="l-nav" aria-label="Main">
                <a href="#experience" :aria-current="section === 'experience' ? 'true' : null">The experience</a>
                <a href="#features" :aria-current="section === 'features' ? 'true' : null">What you can do</a>
                <a href="#how" :aria-current="section === 'how' ? 'true' : null">How it works</a>
            </nav>
            <div class="l-top-actions">
                @auth
                    <a href="{{ route('home') }}" class="l-pill">Open MyFKLab <x-ui.icon name="arrow-up-right" size="16" /></a>
                @else
                    <a href="{{ route('register') }}" class="l-link">Create account</a>
                    <a href="{{ route('login') }}" class="l-pill">Sign in <x-ui.icon name="arrow-up-right" size="16" /></a>
                @endauth
                <button type="button" class="l-menu-btn" x-ref="menuBtn" @click="menuOpen ? closeMenu() : openMenu()" :aria-expanded="menuOpen.toString()" aria-controls="l-menu">
                    <span class="sr-only" x-text="menuOpen ? 'Close menu' : 'Menu'">Menu</span>
                    <span class="l-menu-icon" aria-hidden="true"><i></i><i></i></span>
                </button>
            </div>
        </div>
        <div class="l-menu" id="l-menu" x-show="menuOpen" x-cloak x-transition:enter="l-menu-enter" x-transition:enter-start="l-menu-from" x-transition:leave="l-menu-leave" x-transition:leave-end="l-menu-from">
            <nav class="l-menu-nav" aria-label="Sections">
                <a href="#experience" @click="closeMenu()" :aria-current="section === 'experience' ? 'true' : null"><span class="l-menu-n">01</span>The experience</a>
                <a href="#features" @click="closeMenu()" :aria-current="section === 'features' ? 'true' : null"><span class="l-menu-n">02</span>What you can do</a>
                <a href="#how" @click="closeMenu()" :aria-current="section === 'how' ? 'true' : null"><span class="l-menu-n">03</span>How it works</a>
            </nav>
            <div class="l-menu-foot">
                @auth
                    <a href="{{ route('home') }}" class="l-pill l-menu-pill">Open MyFKLab <x-ui.icon name="arrow-up-right" size="16" /></a>
                @else
                    <a href="{{ route('register') }}" class="l-menu-signin">Create account</a>
                    <a href="{{ route('login') }}" class="l-pill l-menu-pill">Sign in <x-ui.icon name="arrow-up-right" size="16" /></a>
                @endauth
            </div>
            <p class="l-menu-note">Faculty of Computing · UMPSA</p>
        </div>
    </header>

    <main id="main">
        <section class="l-hero" id="top" aria-labelledby="hero-title">
            <div class="l-hero-copy">
                <p class="l-hero-place"><span aria-hidden="true"></span>Faculty of Computing · Pekan</p>
                <h1 id="hero-title" class="l-display">
                    <span class="l-hero-mask"><span class="l-hero-line">Your next idea</span></span>
                    <span class="l-hero-mask"><span class="l-hero-line l-accent">needs a space.</span></span>
                </h1>
                <span class="l-hero-rule" aria-hidden="true"></span>
                <p class="l-hero-lead">Find a workstation, borrow the equipment you need, and keep your lab day moving, all in one place.</p>
                <div class="l-hero-actions">
                    <a href="#experience" class="l-btn l-btn-primary">Explore the experience <x-ui.icon name="arrow-up-right" /></a>
                    @auth
                        <a href="{{ route('home') }}" class="l-btn l-btn-ghost"><x-ui.icon name="arrow-up-right" size="16" />Open MyFKLab</a>
                    @else
                        <a href="{{ route('login') }}" class="l-btn l-btn-ghost"><x-ui.icon name="arrow-up-right" size="16" />Sign in</a>
                    @endauth
                </div>
            </div>

            <div class="l-showcase" id="experience" aria-label="MyFKLab workstation booking">
                <div class="l-window-back" aria-hidden="true">
                    <span class="l-back-title"><i></i>MyFKLab / Lab spaces</span>
                    <span class="l-back-date num" x-text="dayLabel"></span>
                    <span class="l-back-rows"><i></i><i></i><i></i><i></i></span>
                </div>
                <div class="l-window">
                    <div class="l-win-rail" aria-hidden="true">
                        <svg class="l-mark" width="30" height="30" viewBox="0 0 32 32"><rect x=".75" y=".75" width="30.5" height="30.5" rx="9" /><path d="M9.5 21.5v-11l6.5 6.5 6.5-6.5v11" /></svg>
                        <span class="l-win-icon is-active"><x-ui.icon name="layout-grid" /></span>
                        <span class="l-win-icon"><x-ui.icon name="monitor" /></span>
                        <span class="l-win-initials">FK</span>
                    </div>
                    <div class="l-win-main">
                        <div class="l-win-head">
                            <div>
                                <p class="l-win-kicker">My workspace</p>
                                <p class="l-win-title">Lab spaces</p>
                            </div>
                            <div class="l-win-controls">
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
                        <div class="l-win-sub">
                            <div>
                                <p class="l-win-h">Choose a workstation</p>
                                <p class="l-win-p">Find a free desk on the floor plan</p>
                            </div>
                            <p class="l-win-free num"><span></span><span x-text="freeCount + ' of 12 free'"></span></p>
                        </div>
                        <div class="l-plan" x-ref="plan">
                            <span class="l-plan-wall-label">Teaching wall</span>
                            <span class="l-plan-board" aria-hidden="true"></span>
                            <span class="l-plan-storage" aria-hidden="true">Storage</span>
                            <span class="l-plan-entry" aria-hidden="true">Entry</span>
                            <div class="l-desks" role="group" aria-label="Workstations">
                                <template x-for="desk in desks" :key="desk.id">
                                    <button type="button" class="l-desk" :data-desk="desk.id" :data-state="desk.state" :class="{ 'is-selected': selected === desk.id }" :disabled="desk.state !== 'free'" :aria-pressed="(selected === desk.id).toString()" :aria-label="'Workstation ' + desk.id + (desk.state === 'free' ? ', available' : ', reserved')" @click="pick(desk)">
                                        <span class="l-desk-id" x-text="desk.id"></span>
                                        <span class="l-desk-top"><x-ui.icon name="monitor" /></span>
                                        <span class="l-desk-chair" aria-hidden="true"></span>
                                    </button>
                                </template>
                            </div>
                            <span class="l-cursor" x-ref="cursor" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M4 3l7 17 2.5-7.5L21 10z" /></svg></span>
                        </div>
                        <div class="l-win-foot">
                            <span><i class="k-a"></i>Available</span>
                            <span><i class="k-r"></i>Reserved</span>
                            <span><i class="k-s"></i>Selected</span>
                            <span class="l-win-pick num" x-show="selected" x-cloak x-text="selected ? selected + ' · ' + slotText : ''"></span>
                        </div>
                    </div>
                </div>
                <div class="l-demo-controls">
                    <span class="l-demo-caption" x-text="selected ? 'Workstation ' + selected + ' held for you' : lab.name + ', ' + dayLabel"></span>
                    <button type="button" @click="replay()"><span class="l-rot"><x-ui.icon name="arrow-left" size="14" /></span>Replay</button>
                    <button type="button" @click="toggle()" :aria-pressed="(!playing).toString()"><span x-text="playing ? 'Pause' : 'Play'">Play</span></button>
                </div>
            </div>
        </section>

        <section class="l-section" id="features" aria-labelledby="feat-title">
            <h2 id="feat-title" class="l-h2" data-reveal>What you can do</h2>
            <div class="l-roles">
                <article class="l-role" data-reveal>
                    <h3>Students</h3>
                    <ul>
                        <li>Reserve a workstation in any open lab, two hours at a time</li>
                        <li>Get verified once to borrow equipment</li>
                        <li>Keep every booking and its check-in reference in one place</li>
                    </ul>
                </article>
                <article class="l-role" data-reveal>
                    <h3>Lab Technical Staff</h3>
                    <ul>
                        <li>Register equipment with its own QR label</li>
                        <li>Look up any item by scanning its code</li>
                        <li>Review borrowing documents from one queue</li>
                    </ul>
                </article>
                <article class="l-role" data-reveal>
                    <h3>System Administrators</h3>
                    <ul>
                        <li>Approve new student accounts</li>
                        <li>Keep user records current</li>
                        <li>See who reviewed what, and when</li>
                    </ul>
                </article>
            </div>
        </section>

        <section class="l-section" id="how" aria-labelledby="how-title">
            <h2 id="how-title" class="l-h2" data-reveal>How it works</h2>
            <ol class="l-steps">
                <li data-reveal><span class="l-step-n num">1</span><h3>Sign in</h3><p>Use your University ID. New students register once and are approved by the faculty.</p></li>
                <li data-reveal><span class="l-step-n num">2</span><h3>Pick a lab and a time</h3><p>Compare labs by what they have and how full they are, then choose a two-hour block.</p></li>
                <li data-reveal><span class="l-step-n num">3</span><h3>Choose your workstation</h3><p>Pick a free desk on the room’s floor plan, by the window or near the front.</p></li>
                <li data-reveal><span class="l-step-n num">4</span><h3>Walk in and check in</h3><p>Show your booking reference at the lab door and start working.</p></li>
            </ol>
            <div class="l-close" data-reveal>
                <p class="l-close-title">Your seat is waiting.</p>
                @auth
                    <a href="{{ route('home') }}" class="l-btn l-btn-primary">Open MyFKLab <x-ui.icon name="arrow-up-right" /></a>
                @else
                    <a href="{{ route('register') }}" class="l-btn l-btn-primary">Create your account <x-ui.icon name="arrow-up-right" /></a>
                @endauth
            </div>
        </section>
    </main>

    <footer class="l-footer">
        <span>MyFKLab · Faculty of Computing, Universiti Malaysia Pahang Al-Sultan Abdullah</span>
    </footer>
</x-layouts.public>
