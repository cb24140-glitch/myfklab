/**
 * Shell interactions animated with GSAP. Each one explains a state change:
 * the rail collapsing, the hover highlight following the pointer, overlays
 * arriving from the edge they belong to, and the segmented thumb moving to
 * the selected option. All of them are interruptible and respect reduced motion.
 */
import { gsap, ease, dur, prefersReducedMotion } from './index';

const root = document.documentElement;

const remToPx = (value) => parseFloat(value) * parseFloat(getComputedStyle(root).fontSize);

/**
 * Collapse or expand the desktop rail. The grid column tweens from the rail's
 * current width, and the rail content cross-fades over the layout switch.
 */
export function animateRail(collapsed) {
    const state = collapsed ? 'collapsed' : 'expanded';
    const rail = document.querySelector('.shell-rail');
    const visible = rail && getComputedStyle(rail).display !== 'none';

    if (!visible || prefersReducedMotion()) {
        root.style.removeProperty('--rail-current');
        root.dataset.rail = state;
        return null;
    }

    const content = rail.querySelectorAll('.rail-brand, .rail-scroll, .rail-foot');
    const from = rail.getBoundingClientRect().width;
    const to = remToPx(getComputedStyle(root).getPropertyValue(collapsed ? '--rail-w-collapsed' : '--rail-w'));

    gsap.killTweensOf(root);
    gsap.killTweensOf(content);
    root.style.setProperty('--rail-current', `${from}px`);
    root.dataset.rail = state;

    return gsap
        .timeline({ onComplete: () => root.style.removeProperty('--rail-current') })
        .to(root, { '--rail-current': `${to}px`, duration: 0.28, ease: ease.out }, 0)
        .fromTo(content, { opacity: 0 }, { opacity: 1, duration: 0.2, ease: 'power1.out', clearProps: 'opacity' }, 0.08);
}

/**
 * A single highlight that glides between rail links under the pointer.
 * Fine pointers only; touch and reduced motion keep the plain CSS hover.
 */
export function initRailGlide(list) {
    if (!list || 'glide' in list.dataset) return;
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches || prefersReducedMotion()) return;

    list.dataset.glide = '';
    const highlight = document.createElement('span');
    highlight.className = 'rail-hover';
    highlight.setAttribute('aria-hidden', 'true');
    list.prepend(highlight);

    const toY = gsap.quickTo(highlight, 'y', { duration: dur.base, ease: ease.out });
    const toHeight = gsap.quickTo(highlight, 'height', { duration: dur.base, ease: ease.out });
    let shown = false;

    list.addEventListener('pointerover', (event) => {
        const link = event.target.closest('.rail-link');
        if (!link || !list.contains(link)) return;

        if (!shown) {
            gsap.set(highlight, { y: link.offsetTop, height: link.offsetHeight });
            toY(link.offsetTop);
            toHeight(link.offsetHeight);
            gsap.to(highlight, { opacity: 1, duration: dur.fast });
            shown = true;
            return;
        }

        toY(link.offsetTop);
        toHeight(link.offsetHeight);
    });

    list.addEventListener('pointerleave', () => {
        shown = false;
        gsap.to(highlight, { opacity: 0, duration: dur.fast });
    });
}

const overlayParts = (dialog) => ({
    panel: dialog.querySelector('[data-overlay-panel]'),
    scrim: dialog.querySelector('[data-overlay-scrim]'),
});

const offscreen = (edge) => (edge === 'left' ? { xPercent: -100 } : { yPercent: 100 });

/**
 * Open a modal <dialog> drawer or sheet from its edge. Reopening while it is
 * still closing reverses from the current position instead of jumping.
 */
export function openOverlay(dialog, edge) {
    if (!dialog) return;
    const { panel, scrim } = overlayParts(dialog);
    gsap.killTweensOf([panel, scrim]);

    if (!dialog.open) {
        dialog.showModal();
        gsap.set(scrim, { opacity: 0 });
        gsap.set(panel, prefersReducedMotion() ? { opacity: 0 } : offscreen(edge));
    }

    gsap.to(scrim, { opacity: 1, duration: 0.24, ease: 'power1.out' });

    if (prefersReducedMotion()) {
        gsap.to(panel, { opacity: 1, duration: dur.fast });
    } else {
        gsap.to(panel, { xPercent: 0, yPercent: 0, duration: dur.overlay, ease: ease.out });
    }
}

/** Close toward the edge it came from (exits are faster than entrances). */
export function closeOverlay(dialog, edge, instant = false) {
    return new Promise((resolve) => {
        if (!dialog || !dialog.open) {
            resolve(false);
            return;
        }

        const { panel, scrim } = overlayParts(dialog);
        const done = () => {
            dialog.close();
            gsap.set([panel, scrim], { clearProps: 'all' });
            resolve(true);
        };

        gsap.killTweensOf([panel, scrim]);

        if (instant) {
            done();
            return;
        }

        gsap.to(scrim, { opacity: 0, duration: 0.18, ease: 'power1.in' });

        if (prefersReducedMotion()) {
            gsap.to(panel, { opacity: 0, duration: 0.12, onComplete: done });
        } else {
            gsap.to(panel, { ...offscreen(edge), duration: 0.2, ease: ease.exit, onComplete: done });
        }
    });
}

/** Segmented controls: a thumb that slides to the checked option. */
export function initSegmented(scope = document) {
    scope.querySelectorAll('[data-segmented]').forEach((group) => {
        if ('enhanced' in group.dataset) return;

        const thumb = group.querySelector('.segmented-thumb');
        if (!thumb) return;

        const place = (animate) => {
            const checked = group.querySelector('input:checked');
            if (!checked) {
                gsap.set(thumb, { opacity: 0 });
                return;
            }

            const option = checked.closest('.segmented-option');
            const target = { x: option.offsetLeft, width: option.offsetWidth, opacity: 1 };

            if (animate && !prefersReducedMotion()) {
                gsap.to(thumb, { ...target, duration: 0.26, ease: ease.out });
            } else {
                gsap.set(thumb, target);
            }
        };

        group.dataset.enhanced = '';
        place(false);
        group.addEventListener('change', () => place(true));

        if ('ResizeObserver' in window) {
            new ResizeObserver(() => place(false)).observe(group);
        }
    });
}
