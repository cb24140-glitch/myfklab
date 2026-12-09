/**
 * Disclosure dropdown for the top bar (x-data="menu", with x-ref="trigger" on its button).
 * One menu is open at a time. It closes on Escape (returning focus to its button), on a
 * pointer press outside it, and when keyboard focus moves somewhere else on the page.
 */
export default function menu() {
    return {
        open: false,

        init() {
            window.addEventListener('menu:open', (event) => {
                if (event.detail !== this.$root) this.open = false;
            });

            document.addEventListener('pointerdown', (event) => {
                if (this.open && !this.$root.contains(event.target)) this.open = false;
            });

            document.addEventListener('focusin', (event) => {
                if (this.open && !this.$root.contains(event.target)) this.open = false;
            });

            this.$root.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && this.open) {
                    event.stopPropagation();
                    this.close(true);
                }
            });
        },

        toggle() {
            if (this.open) {
                this.close();
                return;
            }

            this.open = true;
            window.dispatchEvent(new CustomEvent('menu:open', { detail: this.$root }));
        },

        close(returnFocus = false) {
            this.open = false;
            if (returnFocus) this.$refs.trigger.focus();
        },
    };
}
