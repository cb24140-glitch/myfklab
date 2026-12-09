/**
 * One short entrance for the page content on a fresh load.
 * Skipped when a view transition already animated the page, on back/forward
 * navigation, and under reduced motion. The inline head script in the layout
 * marks the page as pending so content never flashes before it fades in; a CSS
 * fail-safe reveals it if this script does not run.
 */
import { gsap, ease } from './index';

export function initPageEntrance() {
    const root = document.documentElement;
    const content = document.querySelector('.shell-content');

    if (!content || !root.hasAttribute('data-enter-pending')) {
        root.removeAttribute('data-enter-pending');
        return;
    }

    const blocks = [...content.children].slice(0, 4);

    gsap.fromTo(
        blocks,
        { opacity: 0, y: 8 },
        { opacity: 1, y: 0, duration: 0.42, stagger: 0.05, ease: ease.out, clearProps: 'opacity,transform' },
    );

    root.removeAttribute('data-enter-pending');
}
