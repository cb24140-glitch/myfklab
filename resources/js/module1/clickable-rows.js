/**
 * Clickable table rows (Module 1): a click anywhere on a row follows the row's own link, marked
 * with data-row-link. The link stays the real control, so keyboard and screen reader users keep
 * using it as before, and any other link or button in the row keeps its own action.
 */
export default function clickableRows() {
    return {
        openRow(event) {
            // Links, buttons and form fields inside the row handle their own clicks.
            if (event.target.closest('a, button, input, select, textarea, label')) return;

            // The person was selecting text, for example to copy an email address.
            if (window.getSelection().toString()) return;

            const link = event.target.closest('tr')?.querySelector('[data-row-link]');
            if (! link) return;

            // Ctrl, Command or Shift opens a new tab, as it would on the link itself.
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                window.open(link.href, '_blank', 'noopener');
            } else {
                link.click();
            }
        },
    };
}
