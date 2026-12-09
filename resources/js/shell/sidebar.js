/**
 * Alpine component for the application shell (x-data="shell" on <body>).
 * Owns state only: whether the rail is collapsed (remembered per browser),
 * and the tablet drawer and phone sheet. Motion lives in ../motion.
 */
import Alpine from 'alpinejs';
import { animateRail, initRailGlide, openOverlay, closeOverlay } from '../motion/interactions';
import { initAutoHide } from './auto-hide';

/** localStorage can throw (private windows, blocked storage); fall back to memory. */
const memory = {};
const safeStorage = {
    getItem(key) {
        try {
            return window.localStorage.getItem(key);
        } catch {
            return memory[key] ?? null;
        }
    },
    setItem(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch {
            memory[key] = value;
        }
    },
};

export default function shell() {
    return {
        collapsed: Alpine.$persist(false).as('myfklab:rail').using(safeStorage),
        returnFocus: null,

        init() {
            document.documentElement.dataset.rail = this.collapsed ? 'collapsed' : 'expanded';

            initAutoHide();
            document.querySelectorAll('[data-rail-glide]').forEach(initRailGlide);

            window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
                if (event.matches) this.closeDrawer(true);
            });
            window.matchMedia('(min-width: 48rem)').addEventListener('change', (event) => {
                if (event.matches) this.closeSheet(true);
            });
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.closeDrawer(true);
                    this.closeSheet(true);
                }
            });
        },

        toggleRail() {
            this.collapsed = !this.collapsed;
            animateRail(this.collapsed);
        },

        openDrawer() {
            this.returnFocus = document.activeElement;
            openOverlay(this.$refs.drawer, 'left');
        },

        async closeDrawer(instant = false) {
            if (await closeOverlay(this.$refs.drawer, 'left', instant)) this.restoreFocus();
        },

        openSheet() {
            this.returnFocus = document.activeElement;
            openOverlay(this.$refs.sheet, 'bottom');
        },

        async closeSheet(instant = false) {
            if (await closeOverlay(this.$refs.sheet, 'bottom', instant)) this.restoreFocus();
        },

        restoreFocus() {
            if (this.returnFocus && document.contains(this.returnFocus)) {
                this.returnFocus.focus({ preventScroll: true });
            }
            this.returnFocus = null;
        },
    };
}
