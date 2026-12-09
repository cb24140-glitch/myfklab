/**
 * Flash toasts rendered by <x-ui.toasts>. Each one dismisses itself after its data-timeout
 * (0 means it stays until dismissed), and the countdown pauses while the pointer or keyboard
 * focus is on the notifications, or the tab is in the background. Toasts are added to their
 * live region shortly after load so screen readers announce them, at most three at a time.
 * They describe the action that just happened, so a page restored by Back never shows them.
 */
const VISIBLE_AT_ONCE = 3;
const ANNOUNCE_DELAY = 250;
const LEAVE_MS = 160;

const restoredFromHistory = () => performance.getEntriesByType?.('navigation')[0]?.type === 'back_forward';

export function initToasts() {
    const region = document.querySelector('[data-toasts]');
    if (!region) return;

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) region.remove();
    });

    if (restoredFromHistory()) {
        region.remove();
        return;
    }

    const queue = [];
    for (const stack of region.querySelectorAll('[data-toast-stack]')) {
        for (const toast of stack.querySelectorAll('[data-toast]')) queue.push({ stack, toast });
        stack.replaceChildren();
    }

    const shown = new Set();
    let hovered = false;
    let focused = false;
    let lastPointer = null;

    const paused = () => hovered || focused || document.hidden;
    const update = () => shown.forEach((toast) => (paused() ? pause(toast) : resume(toast)));

    const showNext = () => {
        while (shown.size < VISIBLE_AT_ONCE && queue.length) {
            const { stack, toast } = queue.shift();
            toast.dataset.state = 'entering';
            stack.append(toast);
            shown.add(toast);
            requestAnimationFrame(() => requestAnimationFrame(() => {
                if (toast.dataset.state === 'entering') toast.dataset.state = 'shown';
            }));
            startTimer(toast);
        }
        if (!shown.size && !queue.length) region.remove();
    };

    const dismiss = (toast, byKeyboard = false) => {
        if (!shown.has(toast) || toast.dataset.state === 'leaving') return;
        clearTimeout(toast.timer);

        // Keyboard users move on to the next toast; otherwise focus returns to the page, never to <body>.
        const hadFocus = toast.contains(document.activeElement);
        const next = byKeyboard ? [...shown].find((other) => other !== toast && other.dataset.state === 'shown') : null;

        toast.dataset.state = 'leaving';
        setTimeout(() => {
            toast.remove();
            shown.delete(toast);
            if (hadFocus) {
                const target = next?.querySelector('[data-toast-close]') ?? document.getElementById('main') ?? document.getElementById('auth-main');
                target?.focus({ preventScroll: true });
            }
            // A removed node sends no pointerout or focusout, so read the state again.
            const under = lastPointer && document.elementFromPoint(lastPointer.x, lastPointer.y);
            hovered = Boolean(under && region.contains(under));
            focused = Boolean(region.querySelector(':focus-visible'));
            showNext();
            update();
        }, LEAVE_MS);
    };

    function startTimer(toast) {
        const timeout = Number(toast.dataset.timeout);
        if (!timeout) return;
        toast.remaining = timeout;
        if (!paused()) resume(toast);
    }

    function resume(toast) {
        if (!toast.remaining || toast.dataset.state === 'leaving') return;
        toast.startedAt = performance.now();
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => dismiss(toast), toast.remaining);
    }

    function pause(toast) {
        if (!toast.remaining || !toast.startedAt) return;
        clearTimeout(toast.timer);
        toast.remaining = Math.max(1000, toast.remaining - (performance.now() - toast.startedAt));
        toast.startedAt = null;
    }


    // The region itself ignores the pointer (only toasts take it), so track hover from its children.
    region.addEventListener('pointerover', (event) => {
        lastPointer = { x: event.clientX, y: event.clientY };
        if (!hovered) { hovered = true; update(); }
    });
    region.addEventListener('pointermove', (event) => {
        lastPointer = { x: event.clientX, y: event.clientY };
    });
    region.addEventListener('pointerout', (event) => {
        if (region.contains(event.relatedTarget)) return;
        hovered = false;
        update();
    });
    // Keyboard focus pauses; the focus a mouse click leaves on a button does not.
    region.addEventListener('focusin', (event) => { focused = event.target.matches(':focus-visible'); update(); });
    region.addEventListener('focusout', (event) => {
        if (region.contains(event.relatedTarget)) return;
        focused = false;
        update();
    });
    document.addEventListener('visibilitychange', update);

    region.addEventListener('click', (event) => {
        const close = event.target.closest('[data-toast-close]');
        if (close) dismiss(close.closest('[data-toast]'), event.detail === 0);
    });
    region.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const toast = event.target.closest('[data-toast]');
        if (toast) {
            event.stopPropagation();
            dismiss(toast, true);
        }
    });

    setTimeout(showNext, ANNOUNCE_DELAY);
}
