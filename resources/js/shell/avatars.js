/**
 * Avatar fallback: a profile photo that cannot load (removed, deleted account, network error)
 * is hidden so the initials underneath show. Works for photos that failed before this script ran
 * and for any loaded later.
 */
const SELECTOR = 'img[data-avatar-img]';

const fail = (img) => img.setAttribute('data-failed', '');

export function initAvatars() {
    document.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement && event.target.matches(SELECTOR)) fail(event.target);
    }, true);

    document.querySelectorAll(SELECTOR).forEach((img) => {
        // decode() rejects for a broken image and waits for one still loading (including lazy ones).
        img.decode().catch(() => {
            if (img.isConnected && img.complete && img.naturalWidth === 0) fail(img);
        });
    });
}
