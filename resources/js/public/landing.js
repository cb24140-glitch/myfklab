import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { autoHideHeader } from './auto-hide-header';
import { SHOWCASE_LABS, SHOWCASE_SLOTS, formatShortDay, showcaseDesks, slotLabel, upcomingWeekdays } from './showcase';

gsap.registerPlugin(ScrollTrigger);

const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

export default function landing() {
    return {
        labs: SHOWCASE_LABS,
        days: upcomingWeekdays(),
        slots: SHOWCASE_SLOTS,
        labId: SHOWCASE_LABS[0].id,
        day: null,
        slot: '14',
        selected: null,
        playing: false,
        section: '',
        autoplay: null,
        menuOpen: false,
        slotLabel,
        formatShortDay,

        init() {
            this.day = this.days[0];
            autoHideHeader(document.getElementById('topbar'));
            this.watchSections();
            this.scrollMotion();
            if (!reducedMotion()) setTimeout(() => this.play(), 1600);
            matchMedia('(min-width: 60rem)').addEventListener('change', (event) => event.matches && this.menuOpen && this.closeMenu());
            this.$watch('labId', () => (this.selected = null));
            this.$watch('day', () => (this.selected = null));
            this.$watch('slot', () => (this.selected = null));
        },

        openMenu() {
            this.menuOpen = true;
            document.documentElement.classList.add('is-menu-locked');
            this.$nextTick(() => document.querySelector('#l-menu a')?.focus());
        },

        closeMenu(returnFocus = false) {
            this.menuOpen = false;
            document.documentElement.classList.remove('is-menu-locked');
            if (returnFocus) this.$refs.menuBtn.focus();
        },

        trapMenu(event) {
            const items = [...document.querySelectorAll('#topbar a, #topbar button')].filter((el) => el.offsetParent !== null);
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        get lab() {
            return this.labs.find((lab) => lab.id === this.labId);
        },

        get desks() {
            return showcaseDesks(this.labId, this.day, this.slot);
        },

        get freeCount() {
            return this.desks.filter((desk) => desk.state === 'free').length;
        },

        get dayLabel() {
            return this.day ? formatShortDay(this.day) : '';
        },

        get slotText() {
            return slotLabel(this.slots.find((slot) => slot.id === this.slot));
        },

        pick(desk, fromVisitor = true) {
            if (desk.state !== 'free') return;
            if (fromVisitor) this.stop();
            this.selected = this.selected === desk.id ? null : desk.id;
            if (this.selected && !reducedMotion()) {
                const element = document.querySelector(`[data-desk="${desk.id}"]`);
                if (element) gsap.fromTo(element, { scale: 0.9 }, { scale: 1, duration: 0.5, ease: 'elastic.out(1, 0.55)' });
            }
        },

        play() {
            if (reducedMotion()) return;
            this.stop();
            this.playing = true;
            const cursor = this.$refs.cursor;
            const plan = this.$refs.plan;
            const free = this.desks.filter((desk) => desk.state === 'free').map((desk) => desk.id);
            const sequence = [free[Math.min(5, free.length - 1)], free[Math.min(2, free.length - 1)]];
            this.selected = null;
            const timeline = gsap.timeline({ repeat: -1, repeatDelay: 1.2, onRepeat: () => (this.selected = null) });
            gsap.set(cursor, { opacity: 0, x: plan.clientWidth * 0.85, y: plan.clientHeight * 0.9 });
            timeline.to(cursor, { opacity: 1, duration: 0.3 });
            sequence.forEach((id) => {
                timeline
                    .add(() => {
                        const desk = plan.querySelector(`[data-desk="${id}"]`);
                        if (!desk) return;
                        const box = desk.getBoundingClientRect();
                        const host = plan.getBoundingClientRect();
                        gsap.to(cursor, { x: box.left - host.left + box.width * 0.6, y: box.top - host.top + box.height * 0.7, duration: 0.9, ease: 'power3.inOut' });
                    })
                    .to({}, { duration: 1 })
                    .add(() => {
                        gsap.fromTo(cursor, { scale: 0.8 }, { scale: 1, duration: 0.3 });
                        this.pick({ id, state: 'free' }, false);
                    })
                    .to({}, { duration: 1.4 });
            });
            timeline.to(cursor, { opacity: 0, duration: 0.3 });
            this.autoplay = timeline;
        },

        stop() {
            this.autoplay?.kill();
            this.autoplay = null;
            this.playing = false;
            if (this.$refs.cursor) gsap.to(this.$refs.cursor, { opacity: 0, duration: 0.2 });
        },

        toggle() {
            if (this.playing) this.stop();
            else this.play();
        },

        replay() {
            this.selected = null;
            this.play();
        },

        // The hero entrance is a CSS animation in landing.css, so it starts with the first styled paint.
        scrollMotion() {
            if (reducedMotion()) return;
            // When GSAP first touches an element it folds the CSS translate and rotate properties into
            // its own transform, which would freeze the windows at their entrance offsets. The parallax
            // therefore starts once the CSS entrance on both windows has finished.
            const front = document.querySelector('.l-window');
            const back = document.querySelector('.l-window-back');
            Promise.allSettled([front, back].flatMap((element) => element.getAnimations().map((animation) => animation.finished))).then(() => {
                gsap.to(front, { yPercent: -6, ease: 'none', scrollTrigger: { trigger: '.l-hero', start: 'top top', end: 'bottom top', scrub: true } });
                gsap.to(back, { yPercent: -12, ease: 'none', scrollTrigger: { trigger: '.l-hero', start: 'top top', end: 'bottom top', scrub: true } });
            });
            // Only sections still below the viewport are prepared for their reveal. Anything the visitor
            // can already see, after an anchor link or a restored scroll position, stays as painted.
            const upcoming = gsap.utils.toArray('[data-reveal]').filter((element) => element.getBoundingClientRect().top > innerHeight);
            if (!upcoming.length) return;
            gsap.set(upcoming, { opacity: 0, y: 40 });
            ScrollTrigger.batch(upcoming, {
                start: 'top 88%',
                once: true,
                onEnter: (elements) => gsap.to(elements, { opacity: 1, y: 0, duration: 1, stagger: 0.09, ease: 'expo.out', clearProps: 'opacity,transform' }),
            });
        },

        watchSections() {
            const observer = new IntersectionObserver(
                (entries) => entries.forEach((entry) => entry.isIntersecting && (this.section = entry.target.id)),
                { rootMargin: '-45% 0px -50% 0px' },
            );
            ['experience', 'features', 'how'].forEach((id) => {
                const element = document.getElementById(id);
                if (element) observer.observe(element);
            });
        },
    };
}
