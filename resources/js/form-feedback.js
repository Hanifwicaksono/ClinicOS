const submittedKey = 'clinicos:submitted-form';

// Attributes are read directly because fields named "method" or "action" shadow the form properties.
const isPost = (form) => (form.getAttribute('method') ?? '').toLowerCase() === 'post';

export function controlName(field) {
    const [first, ...rest] = field.split('.');

    return first + rest.map((part) => `[${part}]`).join('');
}

export function findControl(form, field) {
    const names = [controlName(field), `${controlName(field)}[]`, `${controlName(field.replace(/\.\d+$/, ''))}[]`];
    const matches = [...form.elements].filter((element) => names.includes(element.name));

    return matches.find((element) => element.type !== 'hidden')
        ?? (matches.length ? form.querySelector(`#${CSS.escape(`${field}_search`)}`) : null);
}

function formWithControl(field, action) {
    const forms = [...document.querySelectorAll('form')].filter((form) => isPost(form) && findControl(form, field));

    // Several forms can share a field name such as "reason"; never guess which one failed.
    return forms.find((form) => form.getAttribute('action') === action) ?? (forms.length === 1 ? forms[0] : null);
}

function linkError(control, field, message) {
    let error = [...control.form.querySelectorAll('[data-input-error]')].find((element) => element.textContent.includes(message));

    if (! error) {
        error = document.createElement('p');
        error.className = 'mt-2 text-sm font-medium text-red-600';
        error.dataset.inputError = '';
        error.textContent = message;
        const anchor = ['checkbox', 'radio'].includes(control.type) ? control.closest('label') : control.closest('.relative');
        (anchor && control.form.contains(anchor) ? anchor : control).after(error);
    }

    error.id ||= `error-${field.replace(/\W+/g, '-')}`;
    control.setAttribute('aria-invalid', 'true');
    control.setAttribute('aria-describedby', [control.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
    const details = control.closest('details');
    if (details) details.open = true;
}

function showFieldErrors() {
    const submitted = sessionStorage.getItem(submittedKey);
    sessionStorage.removeItem(submittedKey);
    const summary = document.querySelector('[data-field-errors]:not([data-linked])');
    if (! summary) return;
    summary.dataset.linked = '';

    for (const [field, messages] of Object.entries(JSON.parse(summary.dataset.fieldErrors))) {
        const form = formWithControl(field, submitted);
        const control = form && findControl(form, field);
        if (control && control.getAttribute('aria-invalid') !== 'true') linkError(control, field, messages[0]);
    }

    const dialog = [...document.querySelectorAll('[role="dialog"][aria-modal="true"]')].find((element) => element.offsetParent);
    (dialog?.querySelector('[aria-invalid="true"]') ?? summary).focus();
}

function lockSubmit(event) {
    const form = event.target;
    if (event.defaultPrevented || ! isPost(form) || form.getAttribute('target') === '_blank') return;

    if (form.dataset.submitLocked) {
        event.preventDefault();

        return;
    }

    sessionStorage.setItem(submittedKey, form.getAttribute('action') ?? '');
    form.dataset.submitLocked = 'true';
    event.submitter?.setAttribute('aria-busy', 'true');
    // Disable after the browser has collected the submitter's own name and value.
    setTimeout(() => {
        for (const button of form.querySelectorAll('button:not([type="button"]):enabled')) {
            button.disabled = true;
            button.dataset.submitLocked = 'true';
        }
    });
}

function unlockRestoredPage(event) {
    if (! event.persisted) return;

    for (const element of document.querySelectorAll('[data-submit-locked]')) {
        delete element.dataset.submitLocked;
        if (element.matches('button')) element.disabled = false;
    }
    for (const button of document.querySelectorAll('button[aria-busy="true"]')) button.removeAttribute('aria-busy');
    for (const form of document.querySelectorAll('form[x-data]')) {
        const state = window.Alpine?.$data(form);
        if (state && 'submitting' in state) state.submitting = false;
    }
}

if (typeof window !== 'undefined') {
    // Window runs after every document-level handler, so cancelled and fetch-based submits are already prevented.
    window.addEventListener('submit', lockSubmit);
    window.addEventListener('pageshow', unlockRestoredPage);
    document.addEventListener('DOMContentLoaded', showFieldErrors);
    document.addEventListener('livewire:navigated', showFieldErrors);
}
