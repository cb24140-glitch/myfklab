/**
 * MyFKLab motion system: one GSAP instance, one set of curves and durations.
 * Durations and curves mirror the CSS tokens in resources/css/design-system/tokens.css.
 */
import { gsap } from 'gsap';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/** expo.out matches the CSS token cubic-bezier(0.16, 1, 0.3, 1). */
export const ease = {
    out: 'expo.out',
    inOut: 'power2.inOut',
    exit: 'power2.in',
};

export const dur = {
    press: 0.11,
    fast: 0.15,
    base: 0.22,
    overlay: 0.3,
};

export const prefersReducedMotion = () => reducedMotion.matches;

export const onMotionPreferenceChange = (callback) => reducedMotion.addEventListener('change', callback);

gsap.defaults({ ease: ease.out, duration: dur.base, overwrite: 'auto' });

export { gsap };
