/**
 * Light or dark theme for the workspace (x-data="themeToggle"). Light is the default and a
 * chosen theme is remembered per browser; layouts/app.blade.php applies it before first paint.
 * The switch cross-fades so the brightness change is not abrupt, except under reduced motion.
 */
const STORAGE_KEY = 'myfklab:theme';
const BAR_COLORS = { light: '#f6f4ef', dark: '#0b1621' };

function apply(theme) {
    document.documentElement.dataset.theme = theme;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', BAR_COLORS[theme]);
}

export default function themeToggle() {
    return {
        dark: document.documentElement.dataset.theme === 'dark',

        toggle() {
            this.dark = !this.dark;
            const theme = this.dark ? 'dark' : 'light';

            try {
                window.localStorage.setItem(STORAGE_KEY, theme);
            } catch {
                // Storage can be unavailable (private windows); the theme still applies to this page.
            }

            const root = document.documentElement;
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!document.startViewTransition || reduced) {
                apply(theme);
                return;
            }

            root.classList.add('is-theme-switching');
            document.startViewTransition(() => apply(theme)).finished.finally(() => root.classList.remove('is-theme-switching'));
        },
    };
}
