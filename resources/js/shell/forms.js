/**
 * Shared form behaviour for the workspace. The server still validates every request; this
 * only gives earlier feedback and keeps one press from becoming two requests.
 *
 * - A form that changes data (method POST) is sent once, and no other such form is sent
 *   meanwhile. The pressed button shows a spinner and the page's other submit buttons read
 *   as unavailable, until the next page loads.
 * - After a failed submission, focus moves to the first invalid field (or the page-level
 *   alert), so keyboard and screen reader users start where the problem is.
 * - Sign out (data-no-guard) always works, and a stopped or failed navigation releases the form.
 * - File inputs with data-max-kb refuse an oversized or wrong type of file before uploading.
 */
const SVG = 'http://www.w3.org/2000/svg';

/** A line icon matching <x-ui.icon> (same 24px grid and stroke). */
function icon(paths, size, className) {
    const svg = document.createElementNS(SVG, 'svg');
    for (const [name, value] of Object.entries({ viewBox: '0 0 24 24', width: size, height: size, fill: 'none', stroke: 'currentColor', 'stroke-width': '1.75', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false' })) {
        svg.setAttribute(name, value);
    }
    svg.setAttribute('class', className);
    for (const d of paths) {
        const path = document.createElementNS(SVG, 'path');
        path.setAttribute('d', d);
        svg.append(path);
    }
    return svg;
}

const spinner = () => icon(['M21 12a9 9 0 1 1-6.219-8.56'], 16, 'btn-spinner');
const alertIcon = () => icon(['M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0', 'M12 8v4', 'M12 16h.01'], 14, 'shrink-0 mt-px');

// POST covers PUT, PATCH and DELETE (sent as POST with _method). GET searches and dialog forms are left alone.
const changesData = (form) => (form.getAttribute('method') ?? '').toLowerCase() === 'post';

function guardSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !changesData(form) || 'noGuard' in form.dataset) return;

    // One change at a time per page: a second form (Approve, then Reject) would race the first.
    if (document.querySelector('form[data-submitting]')) {
        event.preventDefault();
        return;
    }
    if (event.defaultPrevented) return;

    form.dataset.submitting = '';
    form.setAttribute('aria-busy', 'true');

    const submitter = event.submitter;
    if (submitter?.classList.contains('btn')) {
        submitter.dataset.loading = '';
        submitter.setAttribute('aria-busy', 'true');
        submitter.append(spinner());
    }
    // Every other change on the page waits too, so it should not look available.
    for (const button of document.querySelectorAll('form[method="post" i]:not([data-no-guard]) :is(button[type="submit"], button:not([type]))')) {
        if (button !== submitter && button.getAttribute('aria-disabled') !== 'true') {
            button.setAttribute('aria-disabled', 'true');
            button.dataset.waiting = '';
        }
    }
}

function resetForms() {
    for (const form of document.querySelectorAll('form[data-submitting]')) {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        for (const button of form.querySelectorAll('[data-loading]')) {
            delete button.dataset.loading;
            button.removeAttribute('aria-busy');
            button.querySelector(':scope > .btn-spinner')?.remove();
        }
    }
    for (const button of document.querySelectorAll('[data-waiting]')) {
        button.removeAttribute('aria-disabled');
        delete button.dataset.waiting;
    }
}

const isVisible = (element) => element.getClientRects().length > 0;

function focusFirstProblem() {
    if (window.location.hash) return;
    if (document.activeElement && document.activeElement !== document.body) return;

    const field = [...document.querySelectorAll('main [aria-invalid="true"]')].find(isVisible);
    const target = field ?? [...document.querySelectorAll('main [data-page-alert]')].find(isVisible);
    target?.focus();
}

/* ---------- File inputs ---------- */

function errorFor(input) {
    let error = document.getElementById(`${input.id}-error`);
    if (!error) {
        error = document.createElement('p');
        error.id = `${input.id}-error`;
        error.className = 'field-error';
        error.setAttribute('role', 'alert');
        error.append(alertIcon(), document.createElement('span'));
        input.insertAdjacentElement('afterend', error);
    }
    error.setAttribute('role', 'alert');
    return error;
}

function describe(input, ids) {
    const list = ids.filter((id) => document.getElementById(id));
    if (list.length) input.setAttribute('aria-describedby', list.join(' '));
    else input.removeAttribute('aria-describedby');
}

/** The error replaces the hint while it shows, as x-ui.field renders it. */
function setHint(id, visible) {
    const hint = document.getElementById(id);
    if (hint) hint.hidden = !visible;
}

function problemWith(input, file) {
    const maxKb = Number(input.dataset.maxKb);
    const accepted = (input.accept || '').split(',').map((type) => type.trim().toLowerCase()).filter((type) => type.startsWith('.'));
    const extension = `.${file.name.split('.').pop().toLowerCase()}`;

    if (accepted.length && !accepted.includes(extension)) return input.dataset.typeMessage ?? 'This type of file cannot be uploaded.';
    if (maxKb && file.size > maxKb * 1024) return input.dataset.sizeMessage ?? `Choose a file of ${Math.round(maxKb / 1024)} MB or less.`;

    return '';
}

function checkFile(event) {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !('maxKb' in input.dataset)) return;

    const problem = [...(input.files ?? [])].map((file) => problemWith(input, file)).find(Boolean) ?? '';
    const hintId = `${input.id}-hint`;

    if (problem) {
        input.value = '';
        input.setAttribute('aria-invalid', 'true');
        const error = errorFor(input);
        error.hidden = false;
        (error.querySelector('span') ?? error).textContent = problem;
        setHint(hintId, false);
        describe(input, [error.id]);
        return;
    }

    // A new, acceptable file replaces whatever was wrong with the previous one.
    input.removeAttribute('aria-invalid');
    const error = document.getElementById(`${input.id}-error`);
    if (error) error.hidden = true;
    setHint(hintId, true);
    describe(input, [hintId]);
}

export function initForms() {
    document.addEventListener('submit', guardSubmit);
    document.addEventListener('change', checkFile);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) resetForms();
    });
    // Stopped (Esc, the Stop button) or failed before a new page arrived: the form can be sent again.
    window.navigation?.addEventListener('navigateerror', resetForms);

    // After Alpine has set up the page, so fields it hides are skipped.
    requestAnimationFrame(focusFirstProblem);
}
