/**
 * Hides the header while the visitor scrolls down and brings it back when they scroll up or
 * stop scrolling. It stays visible near the top of the page, while it holds focus, and when
 * reduced motion is preferred.
 */
export function autoHideHeader(header, { revealDelay = 850, threshold = 6 } = {}) {
    if (!header) return;

    const root = document.documentElement;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let lastY = window.scrollY;
    let hidden = false;
    let frameRequested = false;
    let revealTimer = 0;

    const setHidden = (value) => {
        if (value === hidden) return;
        hidden = value;
        root.toggleAttribute('data-bar-hidden', value);
    };

    const update = () => {
        frameRequested = false;
        const y = Math.max(0, window.scrollY);
        root.toggleAttribute('data-scrolled', y > 8);

        if (y < header.offsetHeight + 40 || reducedMotion.matches || header.matches(':focus-within')) {
            setHidden(false);
            lastY = y;
            return;
        }

        const delta = y - lastY;
        if (Math.abs(delta) < threshold) return;

        setHidden(delta > 0);
        lastY = y;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!frameRequested) {
                frameRequested = true;
                requestAnimationFrame(update);
            }
            clearTimeout(revealTimer);
            revealTimer = setTimeout(() => setHidden(false), revealDelay);
        },
        { passive: true },
    );

    header.addEventListener('focusin', () => setHidden(false));
    reducedMotion.addEventListener('change', () => setHidden(false));
    update();
}
