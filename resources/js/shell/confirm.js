/**
 * Confirmation before a destructive or hard-to-undo form action, replacing the browser's
 * confirm(). Mark the form:
 *
 *   <form method="POST" … data-confirm="Delete this account?"
 *         data-confirm-detail="The person can no longer sign in."
 *         data-confirm-action="Delete account">
 *
 * The dialog is modal (focus stays inside, Escape or Cancel closes it), starts on Cancel so
 * a stray Enter never confirms, and returns focus to the button that opened it. Without
 * JavaScript the form submits as usual; the server applies the same rules either way.
 */
let dialog;

function build() {
    dialog = document.createElement('dialog');
    dialog.className = 'confirm';
    dialog.setAttribute('aria-labelledby', 'confirm-title');
    dialog.setAttribute('aria-describedby', 'confirm-detail');
    dialog.innerHTML = `
        <form method="dialog" class="confirm-panel">
            <h2 id="confirm-title" class="confirm-title"></h2>
            <p id="confirm-detail" class="confirm-detail"></p>
            <div class="confirm-actions">
                <button type="submit" value="cancel" class="btn btn-secondary" autofocus>Cancel</button>
                <button type="submit" value="confirm" class="btn btn-danger" data-confirm-button></button>
            </div>
        </form>`;

    // A press on the backdrop (outside the panel) cancels, like Escape.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close('cancel');
    });

    document.body.append(dialog);
}

function ask(form, submitter) {
    if (!dialog) build();

    const { confirm, confirmDetail, confirmAction } = form.dataset;
    dialog.querySelector('#confirm-title').textContent = confirm;
    const detail = dialog.querySelector('#confirm-detail');
    detail.textContent = confirmDetail ?? '';
    detail.hidden = !confirmDetail;
    dialog.querySelector('[data-confirm-button]').textContent = confirmAction ?? submitter?.textContent.trim() ?? 'Confirm';

    dialog.returnValue = '';
    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'confirm') {
            form.dataset.confirmed = '';
            form.requestSubmit(submitter ?? undefined);
            delete form.dataset.confirmed;
            return;
        }
        submitter?.focus({ preventScroll: true });
    }, { once: true });

    dialog.showModal();
}

export function initConfirm() {
    // Capture phase: decide before any other submit handler marks the form as sending.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        // Already confirmed, or a change is already sending (the submit guard in forms.js then ignores the press).
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || 'confirmed' in form.dataset) return;
        if (document.querySelector('form[data-submitting]')) return;

        event.preventDefault();
        ask(form, event.submitter);
    }, true);
}
