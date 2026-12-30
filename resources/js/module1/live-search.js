/**
 * Live search for one staff dashboard section (Module 1). Each section has its own instance, so
 * the review queue and the latest registrations are searched independently.
 *
 * The section's original rows are never replaced: they are hidden while results are shown, so
 * clearing or closing the search brings back exactly what was there.
 */
const DEBOUNCE_MS = 400;
const SIGNED_OUT = 'You are no longer signed in. Reload the page to sign in again.';
const FAILED = 'The search could not be completed. Check your connection and try again.';

export default function liveSearch({ url }) {
    // Kept outside the Alpine state: a reactive proxy would break AbortController.
    let timer = null;
    let request = null;

    return {
        open: false,
        query: '',
        loading: false,
        results: null, // rows from the server as HTML, or null while the original list is shown
        error: '',
        announcement: '',

        toggle() {
            if (this.open) {
                this.close();
            } else {
                this.expand();
            }
        },

        expand() {
            this.open = true;
            this.$nextTick(() => this.$refs.input.focus({ preventScroll: true }));
        },

        close() {
            if (! this.open) return;
            this.restore();
            this.open = false;
            this.$refs.toggle.focus({ preventScroll: true });
        },

        clear() {
            this.restore();
            this.$refs.input.focus();
        },

        /** Runs on every change to the field: searches once typing has paused for 400 ms. */
        queryChanged() {
            if (! this.query.trim()) {
                this.restore();

                return;
            }

            this.cancelPending();
            this.loading = true;
            timer = setTimeout(() => this.search(), DEBOUNCE_MS);
        },

        async search() {
            const term = this.query.trim();
            if (! term) return;

            this.cancelPending();
            const current = new AbortController();
            request = current;
            this.loading = true;
            this.error = '';

            let html = null;
            let announcement = '';
            let error = '';

            try {
                const response = await fetch(`${url}?${new URLSearchParams({ q: term })}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: current.signal,
                });

                if (response.ok && ! response.redirected) {
                    const result = await response.json();
                    html = result.html;
                    announcement = result.total === 1 ? '1 match' : `${result.total} matches`;
                } else {
                    error = response.status === 401 || response.redirected ? SIGNED_OUT : FAILED;
                }
            } catch {
                error = FAILED;
            }

            // A newer search has started, or this one was cleared: its answer is out of date.
            if (request !== current) return;

            this.results = html;
            this.announcement = announcement;
            this.error = error;
            this.loading = false;
        },

        /** Drops the waiting timer and the request in flight. */
        cancelPending() {
            clearTimeout(timer);
            request?.abort();
            request = null;
        },

        restore() {
            this.cancelPending();
            this.query = '';
            this.loading = false;
            this.results = null;
            this.error = '';
            this.announcement = '';
        },
    };
}
