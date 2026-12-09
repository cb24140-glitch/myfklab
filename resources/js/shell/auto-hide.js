/**
 * Smart auto-hide for the top bar (and the phone bottom bar).
 *
 * - Hides while the reader scrolls down past the first screen edge.
 * - Reappears as soon as they scroll up, or when scrolling stops.
 * - Never hides near the top, while a bar holds keyboard focus, while an
 *   overlay or a top-bar menu is open, or when the visitor prefers reduced motion.
 */
import { prefersReducedMotion, onMotionPreferenceChange } from '../motion/index';

export function initAutoHide({ threshold = 8, revealDelay = 600 } = {}) {
    const root = document.documentElement;
    const topbar = document.querySelector('.shell-topbar');
    const bars = document.querySelectorAll('.shell-topbar, .shell-bottombar');

    if (!topbar) return;

    let lastY = window.scrollY;
    let hidden = false;
    let ticking = false;
    let idleTimer = 0;

    const setHidden = (value) => {
        if (value === hidden) return;
        hidden = value;
        if (value) {
            root.dataset.nav = 'hidden';
        } else {
            delete root.dataset.nav;
        }
    };

    const pinned = () =>
        prefersReducedMotion() ||
        document.querySelector('dialog[open]') !== null ||
        topbar.querySelector('[aria-expanded="true"]:not(.topbar-toggle)') !== null ||
        [...bars].some((bar) => bar.matches(':focus-within'));

    const update = () => {
        ticking = false;
        const y = Math.max(0, window.scrollY);

        // Hairline under the bar once content scrolls beneath it.
        root.toggleAttribute('data-scrolled', y > 4);
        if (!header) root.toggleAttribute('data-condensed', y > 72);

        if (y < topbar.offsetHeight + 48 || pinned()) {
            setHidden(false);
            lastY = y;
            return;
        }

        const delta = y - lastY;
        if (Math.abs(delta) < threshold) return;

        setHidden(delta > 0);
        lastY = y;
    };

    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }

        window.clearTimeout(idleTimer);
        idleTimer = window.setTimeout(() => setHidden(false), revealDelay);
    };

    // The page title and primary action condense into the bar once the page header has scrolled under it.
    const header = document.querySelector('.page-header');
    if (header && 'IntersectionObserver' in window) {
        new IntersectionObserver(
            ([entry]) => root.toggleAttribute('data-condensed', !entry.isIntersecting && entry.boundingClientRect.top < 0),
            { rootMargin: `-${topbar.offsetHeight}px 0px 0px 0px` },
        ).observe(header);
    }

    bars.forEach((bar) => bar.addEventListener('focusin', () => setHidden(false)));
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('pageshow', () => {
        lastY = window.scrollY;
        setHidden(false);
        update();
    });
    onMotionPreferenceChange(() => setHidden(false));

    update();
}
