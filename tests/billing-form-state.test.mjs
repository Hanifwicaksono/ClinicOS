import test from 'node:test';
import assert from 'node:assert/strict';
import { applyBillingRetry, setFormBusy, submitFailureMessage } from '../resources/js/rme-autosave.js';

function button(text, { disabled = false, loadingLabel } = {}) {
    return { textContent: text, disabled, dataset: loadingLabel ? { loadingLabel } : {} };
}

function form(buttons) {
    const attributes = new Map();
    return {
        dataset: {},
        setAttribute: (name, value) => attributes.set(name, value),
        removeAttribute: name => attributes.delete(name),
        getAttribute: name => attributes.get(name) ?? null,
        querySelectorAll: () => buttons,
    };
}

test('submitting disables every submit button and shows the loading label; failure restores them', () => {
    const save = button('Catat transaksi manual', { loadingLabel: 'Menyimpan…' });
    const other = button('Batal');
    const alreadyDisabled = button('Terkunci', { disabled: true });
    const careForm = form([save, other, alreadyDisabled]);

    setFormBusy(careForm, save, true);
    assert.equal(careForm.dataset.submitting, 'true');
    assert.equal(careForm.getAttribute('aria-busy'), 'true');
    assert.deepEqual([save.disabled, other.disabled, alreadyDisabled.disabled], [true, true, true]);
    assert.equal(save.textContent, 'Menyimpan…');

    setFormBusy(careForm, save, false);
    assert.equal(careForm.dataset.submitting, 'false');
    assert.equal(careForm.getAttribute('aria-busy'), null);
    assert.deepEqual([save.disabled, other.disabled, alreadyDisabled.disabled], [false, false, true]);
    assert.equal(save.textContent, 'Catat transaksi manual');
});

test('timeouts and dropped connections ask for a reload; server errors keep the input for a retry', () => {
    const timeout = Object.assign(new Error('signal timed out'), { name: 'TimeoutError' });
    assert.match(submitFailureMessage(timeout), /Koneksi terputus.*muat ulang/);
    assert.match(submitFailureMessage(new TypeError('Failed to fetch')), /Koneksi terputus/);
    assert.equal(submitFailureMessage(new Error('Nominal wajib diisi.')), 'Nominal wajib diisi. Isian masih ada. Periksa lalu kirim lagi.');
});

test('retrying a failed receipt prefills the form with a new request id', () => {
    const feedback = { textContent: 'Gagal sebelumnya' };
    const receiptForm = {
        elements: {
            kind: { value: 'PAYMENT', options: [{ value: 'PAYMENT' }] },
            method: { value: 'CASH' }, amount: { value: '' }, request_id: { value: 'old-id' },
        },
        querySelector: () => feedback,
    };

    applyBillingRetry(receiptForm, { kind: 'DEPOSIT', method: 'TRANSFER', amount: '125000.50' }, 'new-id');

    assert.equal(receiptForm.elements.kind.value, 'PAYMENT');
    assert.equal(receiptForm.elements.method.value, 'TRANSFER');
    assert.equal(receiptForm.elements.amount.value, '125000.50');
    assert.equal(receiptForm.elements.request_id.value, 'new-id');
    assert.equal(feedback.textContent, '');
});
