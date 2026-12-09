import { gsap } from 'gsap';

const PLAYED_KEY = 'myfklab:auth-entrance';

function playedThisSession() {
    try {
        if (sessionStorage.getItem(PLAYED_KEY)) return true;
        sessionStorage.setItem(PLAYED_KEY, '1');
    } catch {
        return false;
    }
    return false;
}

/**
 * Draws the floor plan beside the sign-in forms once per browser session. The form itself is
 * never animated, so it can be used immediately, and nothing plays after a failed submit.
 */
export function playAuthEntrance() {
    const plan = document.querySelector('[data-auth-plan]');

    if (!plan || getComputedStyle(plan).display === 'none') return;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (document.querySelector('.auth-main [aria-invalid="true"], .auth-alert')) return;
    if (playedThisSession()) return;

    const timeline = gsap.timeline({ defaults: { ease: 'power2.out' } });

    plan.querySelectorAll('.plan-wall').forEach((wall) => {
        const length = wall.getTotalLength();
        timeline.fromTo(
            wall,
            { strokeDasharray: length, strokeDashoffset: length },
            { strokeDashoffset: 0, duration: 1.3, ease: 'power2.inOut', clearProps: 'strokeDasharray,strokeDashoffset' },
            0,
        );
    });

    timeline
        .from(plan.querySelectorAll('.plan-board, .plan-window, .plan-door, .plan-label'), { opacity: 0, duration: 0.5, clearProps: 'opacity' }, 0.6)
        .from(plan.querySelectorAll('.plan-desk, .plan-chair'), { opacity: 0, duration: 0.4, stagger: 0.02, clearProps: 'opacity' }, 0.7)
        .from('[data-auth-intro] > *', { y: 14, opacity: 0, duration: 0.8, stagger: 0.08, ease: 'expo.out', clearProps: 'opacity,transform' }, 0.1);
}
